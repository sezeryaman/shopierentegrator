<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Barcode extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'product_type',
        'variation_id',
        'barcode',
        'supplier_id',
        'shipping_cost',
        'purchase_price',
        'product_name',
        'category_id',
        'category_name',
        'price',
        'discounted_price',
        'stock_status',
        'stock_quantity',
        'image_url',
        'description',
        'sku',
        'shopier_created_at',
    ];

    protected $casts = [
        'product_id' => 'string',
        'variation_id' => 'string',
        'barcode' => 'string',
        'shipping_cost' => 'decimal:2',
        'purchase_price' => 'decimal:2',
        'price' => 'decimal:2',
        'discounted_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'shopier_created_at' => 'datetime',
    ];

    /**
     * Get the supplier for this barcode
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the supplier movements for this barcode
     */
    public function supplierMovements()
    {
        return $this->hasMany(SupplierMovement::class);
    }

    /**
     * Get average unit cost from movements
     */
    public function getAverageUnitCostAttribute()
    {
        $totalQuantity = $this->supplierMovements()->sum('quantity');
        $totalCost = $this->supplierMovements()->sum('total_cost');
        
        return $totalQuantity > 0 ? $totalCost / $totalQuantity : 0;
    }

    /**
     * Benzersiz barcode oluştur
     */
    public static function generateUniqueBarcode(): string
    {
        do {
            // 13 haneli EAN-13 formatında barcode oluştur
            $barcode = '8' . str_pad(mt_rand(0, 99999999999), 11, '0', STR_PAD_LEFT);
            
            // Check digit hesapla (EAN-13 algoritması)
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += ($i % 2 == 0) ? (int)$barcode[$i] : (int)$barcode[$i] * 3;
            }
            $checkDigit = (10 - ($sum % 10)) % 10;
            $barcode .= $checkDigit;
            
        } while (self::where('barcode', $barcode)->exists());
        
        return $barcode;
    }

    /**
     * Ürün için barcode oluştur
     */
    public static function createForProduct(string $productId, ?int $supplierId = null, ?float $shippingCost = null): self
    {
        // Shopier API'den ürün bilgilerini al
        $shopierService = app(\App\Services\ShopierService::class);
        $productData = null;
        
        try {
            $productData = $shopierService->getProduct($productId);
        } catch (\Exception $e) {
            \Log::warning('Shopier API\'den ürün bilgileri alınamadı', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
        }

        return self::create([
            'product_id' => $productId,
            'product_type' => 'product',
            'variation_id' => null,
            'barcode' => self::generateUniqueBarcode(),
            'supplier_id' => $supplierId,
            'shipping_cost' => $shippingCost,
            'product_name' => $productData['title'] ?? null,
            'category_id' => $productData['categories'][0]['id'] ?? null,
            'category_name' => $productData['categories'][0]['title'] ?? null,
            'price' => $productData['priceData']['price'] ?? null,
            'discounted_price' => $productData['priceData']['discountedPrice'] ?? null,
            'stock_status' => $productData['stockStatus'] ?? 'outOfStock',
            'stock_quantity' => (int) ($productData['stockQuantity'] ?? 0),
            'image_url' => $productData['media'][0]['url'] ?? null,
            'description' => $productData['description'] ?? null,
            'sku' => $productData['sku'] ?? null,
            'shopier_created_at' => isset($productData['dateCreated']) ? \Carbon\Carbon::parse($productData['dateCreated']) : null,
        ]);
    }

    /**
     * Varyant için barcode oluştur
     */
    public static function createForVariant(string $productId, string $variationId, ?int $supplierId = null, ?float $shippingCost = null): self
    {
        // Önce bu varyantın zaten barcode'u var mı kontrol et
        $existingBarcode = self::where('product_id', $productId)
            ->where('product_type', 'variant')
            ->where('variation_id', $variationId)
            ->first();

        if ($existingBarcode) {
            \Log::warning('Varyant için barcode zaten mevcut', [
                'product_id' => $productId,
                'variation_id' => $variationId,
                'existing_barcode' => $existingBarcode->barcode
            ]);
            return $existingBarcode;
        }

        // Shopier API'den ürün bilgilerini al
        $shopierService = app(\App\Services\ShopierService::class);
        $productData = null;
        
        try {
            $productData = $shopierService->getProduct($productId);
        } catch (\Exception $e) {
            \Log::warning('Shopier API\'den ürün bilgileri alınamadı', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
        }

        // Varyant bilgilerini bul
        $variantData = null;
        if ($productData && !empty($productData['variants'])) {
            foreach ($productData['variants'] as $variant) {
                $currentVariationId = $variant['variationId'][0] . '_' . $variant['selectionId'][0];
                if ($currentVariationId === $variationId) {
                    $variantData = $variant;
                    break;
                }
            }
        }

        \Log::info('Varyant için yeni barcode oluşturuluyor', [
            'product_id' => $productId,
            'variation_id' => $variationId,
            'variant_found' => $variantData !== null
        ]);

        return self::create([
            'product_id' => $productId,
            'product_type' => 'variant',
            'variation_id' => $variationId,
            'barcode' => self::generateUniqueBarcode(),
            'supplier_id' => $supplierId,
            'shipping_cost' => $shippingCost,
            'product_name' => $productData ? ($productData['title'] . ' - ' . ($variantData['variationTitle'][0] ?? '') . ' / ' . ($variantData['selectionTitle'][0] ?? '')) : null,
            'category_id' => $productData['categories'][0]['id'] ?? null,
            'category_name' => $productData['categories'][0]['title'] ?? null,
            'price' => $variantData['priceData']['price'] ?? $productData['priceData']['price'] ?? null,
            'discounted_price' => $variantData['priceData']['discountedPrice'] ?? $productData['priceData']['discountedPrice'] ?? null,
            'stock_status' => $variantData['stockStatus'] ?? $productData['stockStatus'] ?? 'outOfStock',
            'stock_quantity' => (int) ($variantData['stockQuantity'] ?? $productData['stockQuantity'] ?? 0),
            'image_url' => $productData['media'][0]['url'] ?? null,
            'description' => $productData['description'] ?? null,
            'sku' => $variantData['sku'] ?? $productData['sku'] ?? null,
            'shopier_created_at' => isset($productData['dateCreated']) ? \Carbon\Carbon::parse($productData['dateCreated']) : null,
        ]);
    }
}
