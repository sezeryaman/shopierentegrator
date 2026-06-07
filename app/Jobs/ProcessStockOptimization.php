<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\ShopierService;
use App\Models\SupplierMovement;
use App\Models\Barcode;

class ProcessStockOptimization implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600;
    public $tries = 1;

    public function __construct() {}

    public function handle()
    {
        try {
            Log::info('=== STOK OPTİMİZASYONU BAŞLADI ===');

            // 1. İşlenecek barkodları al (supplier_movements'ta olmayanlar)
            $barcodes = Barcode::whereNotIn('id', SupplierMovement::pluck('barcode_id'))->get();
            $totalBarcodes = $barcodes->count();

            Log::info("Toplam işlenecek barkod: {$totalBarcodes}");

            if ($totalBarcodes == 0) {
                $this->setStatus('completed', 'İşlenecek barkod yok.');
                return;
            }

            // 2. İstatistikler
            $processed = 0;
            $created = 0;
            $errors = 0;
            $noStock = 0;
            $failedBarcodes = [];

            // 3. Her barkod için işlem yap
            foreach ($barcodes as $barcode) {
                $processed++;

                // Progress güncelle
                $this->setStatus('processing', "İşleniyor: {$processed}/{$totalBarcodes}");

                try {
                    // API'den ürün bilgisi al
                    $shopier = new ShopierService();
                    $product = $shopier->getProduct($barcode->product_id);

                    if (!$product) {
                        $errors++;
                        $failedBarcodes[] = $barcode->id;
                        Log::warning("API hatası - Ürün bulunamadı", [
                            'barcode_id' => $barcode->id,
                            'product_id' => $barcode->product_id
                        ]);
                        continue;
                    }

                    // Stok kontrolü
                    $stockQuantity = 0;
                    $unitCost = 100; // Varsayılan
                    $title = $product['title'] ?? '';

                    if ($barcode->variation_id && isset($product['variants'])) {
                        // Varyant için stok kontrolü
                        foreach ($product['variants'] as $variant) {
                            $variantId = $variant['variationId'][0] . '_' . $variant['selectionId'][0];
                            if ($variantId === $barcode->variation_id) {
                                $stockQuantity = $variant['stockQuantity'] ?? 0;
                                $unitCost = $product['priceData']['discountedPrice'] ?? $product['priceData']['price'] ?? 100;
                                $title .= ' - ' . ($variant['variationTitle'][0] ?? '') . ' / ' . ($variant['selectionTitle'][0] ?? '');
                                break;
                            }
                        }
                    } else {
                        // Ana ürün için stok kontrolü
                        $stockQuantity = $product['stockQuantity'] ?? 0;
                        $unitCost = $product['priceData']['discountedPrice'] ?? $product['priceData']['price'] ?? 100;
                    }

                    // Barcode kayıtlarını canlı stok ile güncelle
                    try {
                        $barcode->update([
                            // 'stock' sütunu kaldırıldığı için canlı adet bilgisini sku alanında tutuyoruz
                            'sku' => (string) $stockQuantity,
                            'stock_status' => $stockQuantity > 0 ? 'inStock' : 'outOfStock',
                        ]);
                    } catch (\Throwable $ex) {
                        Log::warning('Barcode stok (sku) güncelleme başarısız', [
                            'barcode_id' => $barcode->id,
                            'error' => $ex->getMessage()
                        ]);
                    }

                    // Stok varsa hareket oluştur
                    if ($stockQuantity > 0) {
                        SupplierMovement::create([
                            'barcode_id' => $barcode->id,
                            'supplier_id' => $barcode->supplier_id ?? 1,
                            'movement_type' => 'in',
                            'quantity' => $stockQuantity,
                            'unit_cost' => $unitCost,
                            'total_cost' => $stockQuantity * $unitCost,
                            'movement_date' => now(),
                            'notes' => "Shopier API - {$title}"
                        ]);

                        $created++;
                        Log::info("Hareket oluşturuldu", [
                            'barcode_id' => $barcode->id,
                            'quantity' => $stockQuantity,
                            'unit_cost' => $unitCost
                        ]);
                    } else {
                        $noStock++;
                        Log::info("Stok yok", [
                            'barcode_id' => $barcode->id,
                            'product_id' => $barcode->product_id
                        ]);
                    }

                } catch (\Exception $e) {
                    $errors++;
                    $failedBarcodes[] = $barcode->id;
                    Log::error("Barkod işleme hatası", [
                        'barcode_id' => $barcode->id,
                        'error' => $e->getMessage()
                    ]);
                }

                // API limit için bekle
                sleep(1);
            }

            // 4. Başarısız barkodları işaretle (tekrar denememek için)
            if (!empty($failedBarcodes)) {
                // Başarısız barkodlar için boş hareket oluştur (tekrar denememek için)
                foreach ($failedBarcodes as $barcodeId) {
                    try {
                        SupplierMovement::create([
                            'barcode_id' => $barcodeId,
                            'supplier_id' => 1,
                            'movement_type' => 'in',
                            'quantity' => 0,
                            'unit_cost' => 0,
                            'total_cost' => 0,
                            'movement_date' => now(),
                            'notes' => 'API hatası - tekrar deneme engellendi'
                        ]);
                    } catch (\Exception $e) {
                        // Zaten oluşturulmuş olabilir, hata verme
                    }
                }
            }

            // 5. Sonuçları kaydet
            $message = "Tamamlandı! İşlenen: {$processed}, Oluşturulan: {$created}, Stok Yok: {$noStock}, Hata: {$errors}";
            $this->setStatus('completed', $message);

            Log::info("=== STOK OPTİMİZASYONU TAMAMLANDI ===", [
                'processed' => $processed,
                'created' => $created,
                'no_stock' => $noStock,
                'errors' => $errors,
                'failed_barcodes' => count($failedBarcodes)
            ]);

        } catch (\Exception $e) {
            Log::error("Genel hata", [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            $this->setStatus('error', 'Sistem hatası: ' . $e->getMessage());
        }
    }

    private function setStatus($status, $message)
    {
        Cache::put('stock_optimization_status', [
            'status' => $status,
            'message' => $message,
            'timestamp' => now()
        ], 3600);
    }
}
