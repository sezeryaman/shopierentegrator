<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Services\ShopierService;
use App\Models\Barcode;
use Illuminate\Support\Facades\Cache;

class CleanupNotFoundProducts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 3600; // 1 saat timeout
    public $tries = 3; // 3 kez deneme

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(ShopierService $shopierService)
    {
        try {
            Log::info('CleanupNotFoundProducts job başladı');
            
            $removedProducts = [];
            $removedVariants = [];
            $totalChecked = 0;
            $totalRemoved = 0;
            $totalErrors = 0;
            $apiErrors = [];

            // 1. Adım: Benzersiz product_id'leri al
            $uniqueProductIds = Barcode::distinct()->pluck('product_id')->toArray();
            $totalUniqueProducts = count($uniqueProductIds);
            
            Log::info("Toplam {$totalUniqueProducts} benzersiz ürün kontrol edilecek");

            // Progress başlat
            Cache::put('cleanup_not_found_products_progress', [
                'status' => 'running',
                'message' => 'İşlem başlatıldı',
                'progress' => 0,
                'total_products' => $totalUniqueProducts,
                'current_product' => 0,
                'started_at' => now()->toISOString()
            ], 7200); // 2 saat cache

            // 2. Adım: Her benzersiz product_id için API kontrolü yap (batch halinde)
            $notFoundProductIds = [];
            $foundProductData = [];
            $batchSize = 50; // Her batch'te 50 ürün kontrol et
            $delayBetweenBatches = 500000; // 0.5 saniye bekle (microseconds)
            
            for ($i = 0; $i < $totalUniqueProducts; $i += $batchSize) {
                $batch = array_slice($uniqueProductIds, $i, $batchSize);
                
                Log::info("Batch işleniyor: " . ($i + 1) . "-" . min($i + $batchSize, $totalUniqueProducts) . "/{$totalUniqueProducts}");
                
                // Progress güncelle
                $progress = round(($i / $totalUniqueProducts) * 100);
                Cache::put('cleanup_not_found_products_progress', [
                    'status' => 'running',
                    'message' => "Batch işleniyor: " . ($i + 1) . "-" . min($i + $batchSize, $totalUniqueProducts) . "/{$totalUniqueProducts}",
                    'progress' => $progress,
                    'total_products' => $totalUniqueProducts,
                    'current_product' => $i,
                    'started_at' => now()->toISOString()
                ], 7200); // 2 saat cache
                
                foreach ($batch as $productId) {
                    try {
                        $productData = $shopierService->getProduct($productId);
                        
                        if ($productData === null) {
                            $lastError = $shopierService->getLastError();
                            
                            Log::info("Product ID {$productId} için API kontrolü", [
                                'product_data' => $productData,
                                'last_error' => $lastError,
                                'error_contains_404' => strpos($lastError, '404') !== false,
                                'error_contains_product_not_found' => strpos($lastError, 'Product not found') !== false
                            ]);
                            
                            if ($lastError && (strpos($lastError, '404') !== false || strpos($lastError, 'Product not found') !== false)) {
                                $notFoundProductIds[] = $productId;
                                Log::warning("Product ID {$productId} API'de bulunamadı (404)");
                            } else {
                                $apiErrors[] = $productId;
                                Log::error("Product ID {$productId} için API hatası - ürün silinmeyecek", [
                                    'error' => $lastError
                                ]);
                            }
                        } else {
                            $foundProductData[$productId] = $productData;
                        }
                        
                        $totalChecked++;
                        
                        // Her ürün arasında 100ms bekle
                        usleep(100000);
                        
                    } catch (\Exception $e) {
                        $totalErrors++;
                        $apiErrors[] = $productId;
                        Log::error("Product ID {$productId} kontrol hatası - ürün silinmeyecek", [
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                
                // Batch'ler arasında 2 saniye bekle
                if ($i + $batchSize < $totalUniqueProducts) {
                    usleep($delayBetweenBatches);
                }
            }

            Log::info("API kontrolü tamamlandı. {$totalUniqueProducts} ürün kontrol edildi, " . count($notFoundProductIds) . " ürün bulunamadı, " . count($apiErrors) . " API hatası");

            // 3. Adım: Bulunamayan ürünleri toplu sil
            if (!empty($notFoundProductIds)) {
                // Ana ürünleri sil
                $mainProductsToDelete = Barcode::whereIn('product_id', $notFoundProductIds)
                    ->where('product_type', 'product')
                    ->get();
                
                foreach ($mainProductsToDelete as $product) {
                    $removedProducts[] = [
                        'product_id' => $product->product_id,
                        'barcode' => $product->barcode,
                        'product_name' => $product->product_name
                    ];
                }
                
                // Varyantları sil
                $variantsToDelete = Barcode::whereIn('product_id', $notFoundProductIds)
                    ->where('product_type', 'variant')
                    ->get();
                
                foreach ($variantsToDelete as $variant) {
                    $removedVariants[] = [
                        'product_id' => $variant->product_id,
                        'barcode' => $variant->barcode,
                        'variation_id' => $variant->variation_id,
                        'product_name' => $variant->product_name
                    ];
                }
                
                // Toplu silme işlemi
                $deletedCount = Barcode::whereIn('product_id', $notFoundProductIds)->delete();
                $totalRemoved = $deletedCount;
                
                Log::info("Toplu silme tamamlandı. {$deletedCount} kayıt silindi");
            }

            // 4. Adım: Bulunan ürünlerin varyantlarını kontrol et
            foreach ($foundProductData as $productId => $productData) {
                $variantsInDb = Barcode::where('product_id', $productId)
                    ->where('product_type', 'variant')
                    ->get();
                
                foreach ($variantsInDb as $variant) {
                    if (!$variant->variation_id) continue;
                    
                    $variationParts = explode('_', $variant->variation_id);
                    if (count($variationParts) !== 2) continue;
                    
                    $variationId = $variationParts[0];
                    $selectionId = $variationParts[1];
                    
                    $variantFound = false;
                    if (!empty($productData['variants'])) {
                        foreach ($productData['variants'] as $apiVariant) {
                            $apiVariationId = $apiVariant['variationId'][0] ?? $apiVariant['variationId'];
                            $apiSelectionId = $apiVariant['selectionId'][0] ?? $apiVariant['selectionId'];
                            
                            if ($apiVariationId === $variationId && $apiSelectionId === $selectionId) {
                                $variantFound = true;
                                break;
                            }
                        }
                    }
                    
                    if (!$variantFound) {
                        $variant->delete();
                        $removedVariants[] = [
                            'product_id' => $productId,
                            'barcode' => $variant->barcode,
                            'variation_id' => $variant->variation_id,
                            'product_name' => $variant->product_name
                        ];
                        $totalRemoved++;
                    }
                }
            }

            $totalChecked = Barcode::count();

            // Sonuçları cache'e kaydet
            $result = [
                'removed_products' => $removedProducts,
                'removed_variants' => $removedVariants,
                'total_checked' => $totalChecked,
                'total_removed' => $totalRemoved,
                'total_errors' => $totalErrors,
                'unique_products_checked' => $totalUniqueProducts,
                'api_errors' => count($apiErrors),
                'completed_at' => now()->toISOString(),
                'status' => 'completed'
            ];

            Cache::put('cleanup_not_found_products_result', $result, 3600); // 1 saat cache
            Cache::put('cleanup_not_found_products_progress', [
                'status' => 'completed',
                'message' => 'İşlem tamamlandı',
                'progress' => 100,
                'completed_at' => now()->toISOString()
            ], 7200); // 2 saat cache

            Log::info('CleanupNotFoundProducts job tamamlandı', [
                'total_checked' => $totalChecked,
                'total_removed' => $totalRemoved,
                'removed_products' => count($removedProducts),
                'removed_variants' => count($removedVariants),
                'total_errors' => $totalErrors,
                'unique_products_checked' => $totalUniqueProducts,
                'api_errors' => count($apiErrors)
            ]);

        } catch (\Exception $e) {
            Log::error('CleanupNotFoundProducts job hatası', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            throw $e; // Job'u tekrar dene
        }
    }
}
