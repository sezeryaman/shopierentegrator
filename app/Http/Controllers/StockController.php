<?php

namespace App\Http\Controllers;

use App\Models\Barcode;
use App\Models\Supplier;
use App\Models\SupplierMovement;
use App\Services\ShopierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    protected $shopierService;

    public function __construct(ShopierService $shopierService)
    {
        $this->shopierService = $shopierService;
    }

    /**
     * Stok giriş formunu göster
     */
    public function showStockEntry(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get();
        
        return view('stock.entry', compact('suppliers'));
    }

    /**
     * Stok girişi yap
     */
    public function storeStockEntry(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string|exists:barcodes,barcode',
            'supplier_id' => 'required|exists:suppliers,id',
            'quantity' => 'required|integer|min:1',
            'unit_cost' => 'required|numeric|min:0',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            // Barcode'u al
            $barcode = Barcode::where('barcode', $request->barcode)->firstOrFail();
            
            // Tedarikçi hareketi oluştur
            $movement = SupplierMovement::create([
                'supplier_id' => $request->supplier_id,
                'barcode_id' => $barcode->id,
                'quantity' => $request->quantity,
                'unit_cost' => $request->unit_cost,
                'movement_date' => $request->movement_date,
                'notes' => $request->notes
            ]);

            // Shopier API'de stok güncelle
            $this->updateShopierStock($barcode, $request->quantity);

            DB::commit();

            return redirect()->route('stock.movements')->with('success', 'Stok girişi başarıyla yapıldı!');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Stok girişi yapılırken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Tedarikçi hareketlerini listele
     */
    public function showMovements(Request $request)
    {
        $query = SupplierMovement::with(['supplier', 'barcode.supplier'])
                                ->orderBy('movement_date', 'desc');

        // Filtreleme
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('barcode_search')) {
            $query->whereHas('barcode', function($q) use ($request) {
                $q->where('barcode', 'like', '%' . $request->barcode_search . '%');
            });
        }

        if ($request->filled('date_from')) {
            $query->where('movement_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('movement_date', '<=', $request->date_to);
        }

        $movements = $query->paginate(20);
        $suppliers = Supplier::orderBy('name')->get();

        return view('stock.movements', compact('movements', 'suppliers'));
    }

    /**
     * Shopier API'de stok güncelle
     */
    private function updateShopierStock(Barcode $barcode, int $newQuantity)
    {
        try {
            // Mevcut stok miktarını al
            $currentProduct = $this->shopierService->getProduct($barcode->product_id);
            
            if (!$currentProduct) {
                throw new \Exception('Ürün Shopier API\'de bulunamadı!');
            }

            // Eğer varyant ise, varyant stok güncelleme
            if ($barcode->product_type === 'variant') {
                // Varyant için mevcut stok miktarını bul
                $currentStock = $this->getVariantCurrentStock($currentProduct, $barcode->variation_id);
                $newStock = $currentStock + $newQuantity;
                
                // Varyant stok güncelleme işlemi
                $this->updateVariantStock($barcode, $newStock);
            } else {
                // Ana ürün için stok güncelleme
                $currentStock = $currentProduct['stockQuantity'] ?? 0;
                $newStock = $currentStock + $newQuantity;

                // Ürün güncelleme verisi
                $updateData = [
                    'stockQuantity' => $newStock,
                    'stockStatus' => $newStock > 0 ? 'inStock' : 'outOfStock'
                ];

                $result = $this->shopierService->updateProduct($barcode->product_id, $updateData);
                
                if (!$result) {
                    throw new \Exception('Shopier API\'de stok güncellenemedi!');
                }
            }

            \Log::info("Stok güncellendi", [
                'product_id' => $barcode->product_id,
                'barcode' => $barcode->barcode,
                'product_type' => $barcode->product_type,
                'old_stock' => $currentStock ?? 0,
                'new_quantity' => $newQuantity,
                'new_stock' => $newStock ?? 0
            ]);

        } catch (\Exception $e) {
            \Log::error("Stok güncelleme hatası", [
                'barcode' => $barcode->barcode,
                'product_id' => $barcode->product_id,
                'product_type' => $barcode->product_type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Varyantın mevcut stok miktarını al
     */
    private function getVariantCurrentStock($product, $variationId)
    {
        $parts = explode('_', $variationId);
        
        if (count($parts) !== 2) {
            throw new \Exception('Geçersiz varyant ID formatı!');
        }

        $variationId = $parts[0];
        $selectionId = $parts[1];

        if (!isset($product['variants'])) {
            return 0;
        }

        foreach ($product['variants'] as $variant) {
            $variantVariationIds = $variant['variationId'] ?? [];
            $variantSelectionIds = $variant['selectionId'] ?? [];
            
            if (in_array($variationId, $variantVariationIds) && in_array($selectionId, $variantSelectionIds)) {
                $currentStock = $variant['stockQuantity'] ?? 0;
                \Log::info("Varyant mevcut stok bulundu", [
                    'variation_id' => $variationId,
                    'selection_id' => $selectionId,
                    'current_stock' => $currentStock
                ]);
                return $currentStock;
            }
        }

        \Log::warning("Varyant bulunamadı, stok 0 olarak varsayılıyor", [
            'variation_id' => $variationId,
            'selection_id' => $selectionId
        ]);
        return 0;
    }

    /**
     * Varyant stok güncelleme
     */
    private function updateVariantStock(Barcode $barcode, int $newStock)
    {
        // Varyant ID'sini parçala (variationId_selectionId formatında)
        $parts = explode('_', $barcode->variation_id);
        
        if (count($parts) !== 2) {
            throw new \Exception('Geçersiz varyant ID formatı!');
        }

        $variationId = $parts[0];
        $selectionId = $parts[1];

        \Log::info("Varyant stok güncelleme başladı", [
            'barcode' => $barcode->barcode,
            'product_id' => $barcode->product_id,
            'variation_id' => $variationId,
            'selection_id' => $selectionId,
            'new_stock' => $newStock
        ]);

        // Ürünü al ve varyantları güncelle
        $product = $this->shopierService->getProduct($barcode->product_id);
        
        if (!$product || !isset($product['variants'])) {
            throw new \Exception('Ürün varyantları bulunamadı!');
        }

        \Log::info("Ürün varyantları alındı", [
            'product_id' => $barcode->product_id,
            'variants_count' => count($product['variants'])
        ]);

        // Varyantları güncelle ve toplam stok hesapla
        $updatedVariants = [];
        $variantFound = false;
        $totalProductStock = 0; // Ürünün toplam stok miktarı
        
        foreach ($product['variants'] as $index => $variant) {
            // Varyant ID'lerini kontrol et
            $variantVariationIds = $variant['variationId'] ?? [];
            $variantSelectionIds = $variant['selectionId'] ?? [];
            
            \Log::info("Varyant kontrol ediliyor", [
                'variant_index' => $index,
                'variant_variation_ids' => $variantVariationIds,
                'variant_selection_ids' => $variantSelectionIds,
                'searching_variation_id' => $variationId,
                'searching_selection_id' => $selectionId
            ]);
            
            // Bu varyantı güncelle
            if (in_array($variationId, $variantVariationIds) && in_array($selectionId, $variantSelectionIds)) {
                $oldStock = $variant['stockQuantity'] ?? 0;
                $variant['stockQuantity'] = $newStock;
                $variant['stockStatus'] = $newStock > 0 ? 'inStock' : 'outOfStock';
                $variantFound = true;
                
                \Log::info("Varyant bulundu ve güncellendi", [
                    'variant_index' => $index,
                    'old_stock' => $oldStock,
                    'new_stock' => $newStock
                ]);
            }
            
            // Tüm varyantların stok miktarını topla
            $totalProductStock += $variant['stockQuantity'] ?? 0;
            $updatedVariants[] = $variant;
        }

        if (!$variantFound) {
            throw new \Exception("Varyant bulunamadı: variationId={$variationId}, selectionId={$selectionId}");
        }

        // Ürünün stok durumunu belirle
        $productStockStatus = $totalProductStock > 0 ? 'inStock' : 'outOfStock';

        \Log::info("Ürün stok hesaplaması", [
            'total_product_stock' => $totalProductStock,
            'product_stock_status' => $productStockStatus
        ]);

        // Varyantları stok güncellemesi için temizle (priceData ve diğer alanları kaldır)
        $cleanedVariants = $this->shopierService->cleanVariantsForUpdate($updatedVariants);

        // Ürünü güncelle - hem varyantları hem de ana ürün stok bilgilerini
        $updateData = [
            'variants' => $cleanedVariants,
            'stockQuantity' => $totalProductStock,
            'stockStatus' => $productStockStatus
        ];

        \Log::info("Shopier API'ye güncelleme gönderiliyor", [
            'product_id' => $barcode->product_id,
            'update_data' => $updateData
        ]);

        $result = $this->shopierService->updateProduct($barcode->product_id, $updateData);
        
        if (!$result) {
            throw new \Exception('Varyant stok güncellenemedi!');
        }

        \Log::info("Varyant ve ürün stok güncellendi", [
            'product_id' => $barcode->product_id,
            'variation_id' => $variationId,
            'selection_id' => $selectionId,
            'variant_new_stock' => $newStock,
            'product_total_stock' => $totalProductStock,
            'product_stock_status' => $productStockStatus
        ]);
    }

    /**
     * Barcode'a göre stok durumu
     */
    public function getStockStatus($barcode)
    {
        $barcodeModel = Barcode::with(['supplierMovements', 'supplier'])->where('barcode', $barcode)->first();
        
        if (!$barcodeModel) {
            return response()->json([
                'error' => 'Barcode bulunamadı'
            ], 404);
        }
        
        // Stok bilgisini Shopier API'sinden al
        $totalStock = 0;
        try {
            $product = $this->shopierService->getProduct($barcodeModel->product_id);
            
            if ($barcodeModel->product_type === 'product') {
                $totalStock = $product['stockQuantity'] ?? 0;
            } elseif ($barcodeModel->product_type === 'variant') {
                $variationParts = explode('_', $barcodeModel->variation_id);
                if (count($variationParts) === 2) {
                    $variationId = $variationParts[0];
                    $selectionId = $variationParts[1];
                    
                    if (!empty($product['variants'])) {
                        foreach ($product['variants'] as $variant) {
                            $variantVariationId = $variant['variationId'][0] ?? $variant['variationId'] ?? null;
                            $variantSelectionId = $variant['selectionId'][0] ?? $variant['selectionId'] ?? null;
                            
                            if ($variantVariationId === $variationId && $variantSelectionId === $selectionId) {
                                $totalStock = $variant['stockQuantity'] ?? 0;
                                break;
                            }
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('Stok bilgisi API\'den alınamadı', [
                'barcode' => $barcode,
                'error' => $e->getMessage()
            ]);
            // Hata durumunda 0 döndür
            $totalStock = 0;
        }
        
        $averageCost = $barcodeModel->average_unit_cost;
        
        $productTitle = $product['title'] ?? 'Bilinmeyen Ürün';
        $variantTitle = null;

        if ($barcodeModel->product_type === 'variant' && !empty($product['variants'])) {
            $variationParts = explode('_', $barcodeModel->variation_id);
            if (count($variationParts) === 2) {
                $variationId = $variationParts[0];
                $selectionId = $variationParts[1];
                
                foreach ($product['variants'] as $variant) {
                    $variantVariationId = $variant['variationId'][0] ?? $variant['variationId'] ?? null;
                    $variantSelectionId = $variant['selectionId'][0] ?? $variant['selectionId'] ?? null;
                    
                    if ($variantVariationId === $variationId && $variantSelectionId === $selectionId) {
                        $variantTitle = ($variant['variationTitle'][0] ?? '') . ': ' . ($variant['selectionTitle'][0] ?? '');
                        break;
                    }
                }
            }
        }

        return response()->json([
            'barcode' => $barcodeModel->barcode,
            'product_title' => $productTitle,
            'variant_title' => $variantTitle,
            'product_type' => $barcodeModel->product_type,
            'total_stock' => $totalStock,
            'average_cost' => $averageCost,
            'supplier' => $barcodeModel->supplier ? $barcodeModel->supplier->name : null,
            'movements_count' => $barcodeModel->supplierMovements->count()
        ]);
    }
}
