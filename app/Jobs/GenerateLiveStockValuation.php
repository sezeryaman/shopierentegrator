<?php

namespace App\Jobs;

use App\Models\Barcode;
use App\Services\ShopierService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GenerateLiveStockValuation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected string $jobId;

    /**
     * Create a new job instance.
     */
    public function __construct(string $jobId)
    {
        $this->jobId = $jobId;
        $this->onQueue('default');
    }

    /**
     * Execute the job.
     */
    public function handle(ShopierService $shopierService): void
    {
        $progressKey = "live_stock_valuation_progress_{$this->jobId}";
        $resultKey = "live_stock_valuation_result_{$this->jobId}";

        // Sadece varyant ve veritabanına göre inStock olanları hedefleyerek seti küçült
        $targetBarcodes = Barcode::where('product_type', 'variant')
            ->where('stock_status', 'inStock')
            ->get(['id', 'product_id', 'variation_id', 'price', 'barcode', 'product_name']);

        $totalItems = $targetBarcodes->pluck('product_id')->unique()->count();
        $processed = 0;

        Cache::put($progressKey, [
            'status' => 'running',
            'total_products' => $totalItems,
            'processed_products' => 0,
            'percentage' => 0,
            'message' => 'Canlı stok değer hesaplaması başlatıldı...'
        ], 600);

        $totalValue = 0.0;
        $totalCount = 0;

        // product_id'ye göre grupla, her ürün için tek API çağrısı yap
        $byProduct = $targetBarcodes->groupBy('product_id');

        $productIndex = 0;
        foreach ($byProduct as $productId => $barcodes) {
            try {
                // Basit retry ile rate limit durumlarına karşı dayanıklılık
                $product = null;
                $maxAttempts = 3;
                $attempt = 0;
                $backoffsMs = [300, 600, 1200]; // kademeli bekleme

                while ($attempt < $maxAttempts && !$product) {
                    $attempt++;
                    $product = $shopierService->getProduct($productId);
                    if ($product) {
                        break;
                    }
                    // Bekle ve tekrar dene
                    $delay = $backoffsMs[min($attempt - 1, count($backoffsMs) - 1)];
                    usleep($delay * 1000);
                }

                if (!$product) {
                    $processed++;
                    $this->updateProgress($progressKey, $totalItems, $processed, "Ürün bulunamadı: {$productId}");
                    // Rate limit ihtimali için daha fazla bekleme
                    usleep(300000); // 300ms
                    continue;
                }

                // Varyantları hızlı erişim için map'le
                $variantMap = [];
                if (!empty($product['variants'])) {
                    foreach ($product['variants'] as $variant) {
                        $vId = $variant['variationId'][0] ?? $variant['variationId'] ?? null;
                        $sId = $variant['selectionId'][0] ?? $variant['selectionId'] ?? null;
                        if ($vId && $sId) {
                            $variantMap[$vId . '_' . $sId] = $variant;
                        }
                    }
                }

                foreach ($barcodes as $barcode) {
                    $variant = $variantMap[$barcode->variation_id] ?? null;
                    if (!$variant) {
                        continue;
                    }
                    $liveQty = (int) ($variant['stockQuantity'] ?? 0);
                    $livePrice = (float) ($variant['priceData']['discountedPrice'] ?? $variant['priceData']['price'] ?? $barcode->price ?? 0);

                    if ($liveQty > 0 && $livePrice > 0) {
                        $totalValue += ($liveQty * $livePrice);
                        $totalCount += $liveQty;
                    }
                }

                $processed++;
                $this->updateProgress($progressKey, $totalItems, $processed, "Ürün işlendi: {$productId}");

                // Rate limit'e takılmamak için bekleme (artırıldı)
                usleep(350000); // 350ms

                // Her 10 üründe bir ekstra bekleme
                $productIndex++;
                if ($productIndex % 10 === 0) {
                    usleep(1500000); // 1.5s
                }
            } catch (\Throwable $e) {
                Log::error('Live stock valuation job error', [
                    'product_id' => $productId,
                    'error' => $e->getMessage()
                ]);
                $processed++;
                $this->updateProgress($progressKey, $totalItems, $processed, "Hata: {$productId}");
                usleep(500000);
            }
        }

        Cache::put($resultKey, [
            'total_value' => $totalValue,
            'total_quantity' => $totalCount,
            'generated_at' => now()->toDateTimeString(),
        ], 3600);

        Cache::put($progressKey, [
            'status' => 'completed',
            'total_products' => $totalItems,
            'processed_products' => $processed,
            'percentage' => 100,
            'message' => 'Hesaplama tamamlandı.'
        ], 600);
    }

    private function updateProgress(string $progressKey, int $total, int $processed, string $message): void
    {
        $percentage = $total > 0 ? (int) floor(($processed / $total) * 100) : 100;
        Cache::put($progressKey, [
            'status' => 'running',
            'total_products' => $total,
            'processed_products' => $processed,
            'percentage' => $percentage,
            'message' => $message
        ], 600);
    }
}


