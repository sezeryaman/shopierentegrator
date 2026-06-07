<?php

namespace App\Http\Controllers;

use App\Models\Refund;
use App\Models\Order;
use App\Services\ShopierService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Barcode;

class RefundController extends Controller
{
    protected $shopierService;

    public function __construct(ShopierService $shopierService)
    {
        $this->shopierService = $shopierService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Refund::query();

        // Filtreleme
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->order_type);
        }

        if ($request->filled('order_id')) {
            $query->where('order_id', 'like', '%' . $request->order_id . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('date_created', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date_created', '<=', $request->date_to);
        }

        $refunds = $query->orderByRaw('CASE WHEN date_refunded IS NULL THEN 0 ELSE 1 END')
                         ->orderBy('date_refunded', 'desc')
                         ->orderBy('created_at', 'desc')
                         ->paginate(20);

        // Filtre seçenekleri
        $filterOptions = [
            'statuses' => [
                'pending' => 'Beklemede',
                'succeeded' => 'Başarılı',
                'failed' => 'Başarısız'
            ],
            'types' => [
                'full' => 'Tam İade',
                'partial' => 'Kısmi İade'
            ],
            'order_types' => [
                'shopier' => 'Shopier',
                'store' => 'Mağaza',
                'internet' => 'İnternet'
            ]
        ];

        return view('refunds.index', compact('refunds', 'filterOptions'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $orderId = $request->get('order_id');
        $orderType = $request->get('order_type', 'shopier');
        
        // Eğer order_id yoksa, kullanıcıyı uyar
        if (!$orderId) {
            return redirect()->route('refunds.index')
                ->with('error', 'İade oluşturmak için bir sipariş seçmelisiniz. Lütfen sipariş detayından iade işlemi yapın.');
        }
        
        // Order type'ı dönüştür: store ve internet -> local
        if ($orderType === 'store' || $orderType === 'internet') {
            $orderType = 'local';
        }
        
        // Aynı sipariş için zaten iade talebi var mı kontrol et
        $existingRefund = Refund::where('order_id', $orderId)
                                ->where('order_type', $orderType)
                                ->first();

        if ($existingRefund) {
            return redirect()->route('refunds.show', $existingRefund)
                ->with('info', 'Bu sipariş için zaten bir iade talebi mevcut. İade detaylarını görüntülüyorsunuz.');
        }
        
        $order = null;
        if ($orderId) {
            if ($orderType === 'shopier') {
                $order = $this->shopierService->getOrder($orderId);
            } else {
                // Yerel sipariş için ID'yi kullan, product ilişkisini yüklemeden
                $order = Order::with('lineItems.barcode')->find($orderId);
            }
        }

        return view('refunds.create', compact('order', 'orderId', 'orderType'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'order_type' => 'required|in:shopier,local',
            'type' => 'required|in:full,partial',
            'reason' => 'required|string|max:500',
            'refund_items' => 'required_if:type,partial|json',
            'total' => 'required_if:type,partial|numeric|min:0',
        ]);

        // Aynı sipariş için zaten iade talebi var mı kontrol et
        $existingRefund = Refund::where('order_id', $request->order_id)
                                ->where('order_type', $request->order_type)
                                ->first();

        if ($existingRefund) {
            return back()->with('error', 'Bu sipariş için zaten bir iade talebi mevcut. İade ID: #' . $existingRefund->id);
        }

        DB::beginTransaction();
        try {
            $order = $this->getOrderForRefund($request->order_type, $request->order_id);
            if (!$order) {
                return back()->with('error', 'İade yapılacak sipariş bulunamadı.');
            }

            $refundItems = [];
            $total = 0;

            if ($request->type === 'full') {
                $lineItems = $order['lineItems'] ?? $order->lineItems ?? [];
                foreach ($lineItems as $item) {
                    // Shopier siparişi için
                    if (isset($item['productId'])) {
                        $refundItems[] = [
                            'product_id' => $item['productId'],
                            'variant_id' => $item['variantId'] ?? null,
                            'quantity' => $item['quantity'],
                        ];
                    } else {
                        // Yerel sipariş için - barcode ilişkisini kontrol et
                        if ($item->barcode && is_object($item->barcode)) {
                            // barcode bir ilişki objesi
                            $refundItems[] = [
                                'product_id' => $item->barcode->product_id,
                                'variant_id' => $item->barcode->variation_id,
                                'quantity' => $item->quantity,
                            ];
                        } else {
                            // barcode bir string veya null, Barcode tablosundan bul
                            $barcodeRecord = null;
                            if ($item->barcode) {
                                $barcodeRecord = \App\Models\Barcode::where('barcode', $item->barcode)->first();
                            }
                            
                            if ($barcodeRecord) {
                                $refundItems[] = [
                                    'product_id' => $barcodeRecord->product_id,
                                    'variant_id' => $barcodeRecord->variation_id,
                                    'quantity' => $item->quantity,
                                ];
                            } else {
                                Log::warning('Barcode record not found for line item', [
                                    'line_item_id' => $item->id ?? 'unknown',
                                    'barcode' => $item->barcode
                                ]);
                            }
                        }
                    }
                }
                $total = $order['total'] ?? $order->total;
            } else { // Kısmi iade
                $refundItems = json_decode($request->refund_items, true);
                $total = $request->total;
            }

            if (empty($refundItems)) {
                return back()->with('error', 'İade edilecek ürün bulunamadı.');
            }

            $refund = Refund::create([
                'order_id' => $request->order_id,
                'order_type' => $request->order_type,
                'type' => $request->type,
                'total' => $total,
                'currency' => $this->getOrderCurrency($order, $request->order_type),
                'reason' => $request->reason,
                'status' => 'pending', // İade talebi oluşturulduğunda beklemeye al
                'items' => $refundItems, // İade edilecek ürünleri JSON olarak kaydet
                'date_created' => now(), // İade oluşturulma tarihi
            ]);

            // Stok güncellemesi artık burada yapılmayacak, iade durumu "succeeded" olduğunda yapılacak

            DB::commit();

            Log::info('Refund created successfully', ['refund_id' => $refund->id]);
            return redirect()->route('refunds.show', $refund)
                           ->with('success', 'İade talebi başarıyla oluşturuldu. Stok güncellemesi iade onaylandığında yapılacak.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Refund creation failed', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);
            return back()->with('error', 'İade oluşturulurken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Helper to get order details from local or Shopier.
     */
    private function getOrderForRefund($orderType, $orderId)
    {
        if ($orderType === 'shopier') {
            return $this->shopierService->getOrder($orderId);
        }
        // Yerel sipariş için barcode ilişkisini yükle
        return Order::with(['lineItems.barcode'])->find($orderId);
    }

    /**
     * Updates stock for the refunded items via Shopier API.
     */
    private function updateStockForRefundedItems(array $refundItems)
    {
        Log::info('Starting stock restoration for refunded items.', ['items' => $refundItems]);

        foreach ($refundItems as $item) {
            $productId = $item['product_id'] ?? null;
            $variantId = $item['variant_id'] ?? null;
            $quantity = $item['quantity'] ?? 0;

            Log::info('Processing refund item for stock update', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'item_data' => $item
            ]);

            if (!$productId || $quantity <= 0) {
                Log::warning('Skipping stock update for invalid item.', ['item' => $item]);
                continue;
            }

            try {
                // Eğer variant_id varsa, varyant stok güncellemesi yap
                if ($variantId) {
                    Log::info('Calling ShopierService updateVariantStockForRefund for variant product', [
                        'product_id' => $productId,
                        'variant_id' => $variantId,
                        'quantity' => $quantity
                    ]);
                    
                    // Önce mevcut varyant stok bilgisini al
                    $product = $this->shopierService->getProduct($productId);
                    if (!$product) {
                        throw new \Exception("Ürün bulunamadı: {$productId}");
                    }

                    // Varyant ID'sini parçala
                    $parts = explode('_', $variantId);
                    if (count($parts) !== 2) {
                        throw new \Exception('Geçersiz varyant ID formatı: ' . $variantId);
                    }

                    $variationId = $parts[0];
                    $selectionId = $parts[1];

                    // Varyantı bul ve mevcut stok bilgisini al
                    $currentVariantStock = 0;
                    if (isset($product['variants'])) {
                        foreach ($product['variants'] as $variant) {
                            $variantVariationIds = $variant['variationId'] ?? [];
                            $variantSelectionIds = $variant['selectionId'] ?? [];
                            
                            if (in_array($variationId, $variantVariationIds) && in_array($selectionId, $variantSelectionIds)) {
                                $currentVariantStock = $variant['stockQuantity'] ?? 0;
                                break;
                            }
                        }
                    }
                   
                    // Sadece iade miktarını gönder, toplam stok hesaplamasını ShopierService yapsın
                    Log::info('Calculating refund quantity for stock update', [
                        'current_variant_stock' => $currentVariantStock,
                        'refund_quantity' => $quantity
                    ]);

                    $result = $this->shopierService->updateVariantStockForRefund($productId, $variantId, $quantity);
                    
                    Log::info('ShopierService updateVariantStockForRefund result', [
                        'product_id' => $productId,
                        'variant_id' => $variantId,
                        'current_stock' => $currentVariantStock,
                        'refund_quantity' => $quantity,
                        'result' => $result
                    ]);
                } else {
                    // Normal ürün için stok güncellemesi
                    Log::info('Calling ShopierService updateProductStock for regular product', [
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'operation' => 'add'
                    ]);
                    
                    $result = $this->shopierService->updateProductStock($productId, $quantity, 'add');
                    
                    Log::info('ShopierService updateProductStock result', [
                        'product_id' => $productId,
                        'result' => $result
                    ]);
                }

                Log::info('Stock updated via API for refunded item.', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'quantity_restored' => $quantity
                ]);

            } catch (\Exception $e) {
                Log::error('Failed to update stock for a refunded item via API.', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Bir üründe hata olsa bile diğerlerini denemeye devam et, ama hatayı logla.
                // İsteğe bağlı olarak burada işlemi durdurup ana hataya dahil edilebilir.
            }
        }
        
        Log::info('Finished stock restoration for refunded items.', [
            'total_items_processed' => count($refundItems)
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(Refund $refund)
    {
        // İade detaylarını getir
        if ($refund->shopier_id && $refund->order_type === 'shopier') {
            $shopierRefund = $this->shopierService->getRefund($refund->shopier_id);
            if ($shopierRefund) {
                // API'den gelen güncel bilgileri güncelle
                $refund->update([
                    'status' => $shopierRefund['status'],
                    'date_refunded' => $shopierRefund['dateRefunded'] ?? null
                ]);
            }
        }

        return view('refunds.show', compact('refund'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Refund $refund)
    {
        // Sipariş bilgisini bul
        $order = null;
        if ($refund->order_type === 'shopier') {
            $order = $this->shopierService->getOrder($refund->order_id);
        } else {
            $order = \App\Models\Order::find($refund->order_id);
        }
        return view('refunds.edit', compact('refund', 'order'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Refund $refund)
    {
        $request->validate([
            'status' => 'required|in:pending,succeeded,failed',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $oldStatus = $refund->status;
            $newStatus = $request->status;
            
            // Güncellenecek alanları hazırla
            $updateData = $request->only(['status', 'reason']);
            
            // Eğer durum "succeeded" olarak değiştiriliyorsa ve önceden "succeeded" değilse
            if ($newStatus === 'succeeded' && $oldStatus !== 'succeeded') {
                // İade tarihini güncelle
                $updateData['date_refunded'] = now();
                
                // Stok güncellemesi yap - mevcut items'ı kullan
                $refundItems = $refund->items ?? [];
                
                if (!empty($refundItems)) {
                    Log::info('Starting stock update for succeeded refund', [
                        'refund_id' => $refund->id,
                        'refund_type' => $refund->type,
                        'refund_items_count' => count($refundItems)
                    ]);
                   
                    $this->updateStockForRefundedItems($refundItems);
                    
                    Log::info('Stock update completed for succeeded refund', ['refund_id' => $refund->id]);
                }
            }
            
            $refund->update($updateData);

            Log::info('Refund updated successfully', [
                'refund_id' => $refund->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus
            ]);
            
            $message = 'İade başarıyla güncellendi.';
            if ($newStatus === 'succeeded' && $oldStatus !== 'succeeded') {
                $message .= ' Stoklar güncellendi.';
            }
            
            return redirect()->route('refunds.show', $refund)
                           ->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Refund update failed', [
                'refund_id' => $refund->id,
                'error' => $e->getMessage(),
            ]);
            return back()->with('error', 'İade güncellenirken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Refund $refund)
    {
        try {
            // Shopier'den gelen iadeler silinemez
            if ($refund->shopier_id) {
                return back()->with('error', 'Shopier\'den gelen iade bilgileri silinemez.');
            }

            // Eğer iade başarılı durumda ise stokları geri al
            if ($refund->status === 'succeeded') {
                $refundItems = $refund->items ?? [];
                
                if (!empty($refundItems)) {
                    Log::info('Starting stock reversal for deleted succeeded refund', [
                        'refund_id' => $refund->id,
                        'refund_items_count' => count($refundItems)
                    ]);
                    
                    $this->reverseStockForRefundedItems($refundItems);
                    
                    Log::info('Stock reversal completed for deleted succeeded refund', ['refund_id' => $refund->id]);
                }
            }

            $refund->delete();
            
            $message = 'İade kaydı başarıyla silindi!';
            if ($refund->status === 'succeeded') {
                $message .= ' Stoklar geri alındı.';
            }
            
            return redirect()->route('refunds.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Refund deletion failed', [
                'refund_id' => $refund->id,
                'error' => $e->getMessage()
            ]);
            return back()->with('error', 'İade silinirken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Sync refunds from Shopier API
     */
    public function syncFromShopier()
    {
        try {
            Log::info('Starting refund sync from Shopier API');
            
            $page = 1;
            $limit = 50;
            $totalSynced = 0;
            
            do {
                $refunds = $this->shopierService->getRefunds($limit, $page);
                
                if (empty($refunds)) {
                    break;
                }
                
                foreach ($refunds as $shopierRefund) {
                    try {
                        // İade zaten var mı kontrol et
                        $existingRefund = Refund::where('shopier_id', $shopierRefund['id'])->first();
                        
                        if (!$existingRefund) {
                            // Yeni iade oluştur
                            $refundData = [
                                'shopier_id' => $shopierRefund['id'],
                                'order_id' => $shopierRefund['orderId'] ?? null,
                                'order_type' => 'shopier',
                                'type' => $this->mapRefundType($shopierRefund['type'] ?? 'full'),
                                'total' => $shopierRefund['total'] ?? 0,
                                'currency' => $shopierRefund['currency'] ?? 'TRY',
                                'reason' => $shopierRefund['reason'] ?? '',
                                'status' => $this->mapRefundStatus($shopierRefund['status'] ?? 'pending'),
                                'date_created' => $shopierRefund['dateCreated'] ?? now(),
                                'date_refunded' => $shopierRefund['dateRefunded'] ?? null,
                                'items' => $shopierRefund['items'] ?? []
                            ];
                            
                            Refund::create($refundData);
                            $totalSynced++;
                            
                            Log::info('New refund synced from Shopier', [
                                'shopier_id' => $shopierRefund['id'],
                                'order_id' => $shopierRefund['orderId'] ?? null
                            ]);
                        } else {
                            // Mevcut iadeyi güncelle
                            $existingRefund->update([
                                'status' => $this->mapRefundStatus($shopierRefund['status'] ?? 'pending'),
                                'date_refunded' => $shopierRefund['dateRefunded'] ?? null,
                                'reason' => $shopierRefund['reason'] ?? $existingRefund->reason
                            ]);
                            
                            Log::info('Existing refund updated from Shopier', [
                                'shopier_id' => $shopierRefund['id'],
                                'status' => $shopierRefund['status'] ?? 'pending'
                            ]);
                        }
                    } catch (\Exception $e) {
                        Log::error('Error syncing individual refund', [
                            'shopier_id' => $shopierRefund['id'] ?? 'unknown',
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                
                $page++;
                
            } while (count($refunds) === $limit);
            
            Log::info('Refund sync completed', ['total_synced' => $totalSynced]);
            
            return redirect()->route('refunds.index')
                           ->with('success', "Shopier'den {$totalSynced} iade senkronize edildi.");
            
        } catch (\Exception $e) {
            Log::error('Refund sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->route('refunds.index')
                           ->with('error', 'İade senkronizasyonu başarısız: ' . $e->getMessage());
        }
    }

    /**
     * Map Shopier refund type to local type
     */
    private function mapRefundType($shopierType)
    {
        $typeMap = [
            'full' => 'full',
            'partial' => 'partial'
        ];
        
        return $typeMap[$shopierType] ?? 'full';
    }

    /**
     * Map Shopier refund status to local status
     */
    private function mapRefundStatus($shopierStatus)
    {
        $statusMap = [
            'pending' => 'pending',
            'processing' => 'processing',
            'succeeded' => 'succeeded',
            'failed' => 'failed',
            'cancelled' => 'cancelled'
        ];
        
        return $statusMap[$shopierStatus] ?? 'pending';
    }

    /**
     * Reverse stock for refunded items when refund is deleted
     */
    private function reverseStockForRefundedItems(array $refundItems)
    {
        Log::info('Starting stock reversal for refunded items.', ['items' => $refundItems]);

        foreach ($refundItems as $item) {
            $productId = $item['product_id'] ?? null;
            $variantId = $item['variant_id'] ?? null;
            $quantity = $item['quantity'] ?? 0;

            Log::info('Processing refund item for stock reversal', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'item_data' => $item
            ]);

            if (!$productId || $quantity <= 0) {
                Log::warning('Skipping stock reversal for invalid item.', ['item' => $item]);
                continue;
            }

            try {
                // Eğer variant_id varsa, varyant stok güncellemesi yap
                if ($variantId) {
                    Log::info('Calling ShopierService updateVariantStockForRefund for variant product reversal', [
                        'product_id' => $productId,
                        'variant_id' => $variantId,
                        'quantity' => $quantity
                    ]);
                    
                    // Önce mevcut varyant stok bilgisini al
                    $product = $this->shopierService->getProduct($productId);
                    if (!$product) {
                        throw new \Exception("Ürün bulunamadı: {$productId}");
                    }

                    // Varyant ID'sini parçala
                    $parts = explode('_', $variantId);
                    if (count($parts) !== 2) {
                        throw new \Exception('Geçersiz varyant ID formatı: ' . $variantId);
                    }

                    $variationId = $parts[0];
                    $selectionId = $parts[1];

                    // Varyantı bul ve mevcut stok bilgisini al
                    $currentVariantStock = 0;
                    if (isset($product['variants'])) {
                        foreach ($product['variants'] as $variant) {
                            $variantVariationIds = $variant['variationId'] ?? [];
                            $variantSelectionIds = $variant['selectionId'] ?? [];
                            
                            if (in_array($variationId, $variantVariationIds) && in_array($selectionId, $variantSelectionIds)) {
                                $currentVariantStock = $variant['stockQuantity'] ?? 0;
                                break;
                            }
                        }
                    }

                    // Sadece iade miktarını gönder, stok azaltma işlemini ShopierService yapsın
                    Log::info('Calculating refund quantity for stock reversal', [
                        'current_variant_stock' => $currentVariantStock,
                        'refund_quantity' => $quantity
                    ]);

                    $result = $this->shopierService->updateVariantStockForRefundReversal($productId, $variantId, $quantity);
                    
                    Log::info('ShopierService updateVariantStockForRefundReversal result', [
                        'product_id' => $productId,
                        'variant_id' => $variantId,
                        'current_stock' => $currentVariantStock,
                        'refund_quantity' => $quantity,
                        'result' => $result
                    ]);
                } else {
                    // Normal ürün için stok güncellemesi
                    Log::info('Calling ShopierService updateProductStock for regular product reversal', [
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'operation' => 'subtract'
                    ]);
                    
                    $result = $this->shopierService->updateProductStock($productId, $quantity, 'subtract');
                    
                    Log::info('ShopierService updateProductStock reversal result', [
                        'product_id' => $productId,
                        'result' => $result
                    ]);
                }

                Log::info('Stock reversed via API for deleted refund item.', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'quantity_reversed' => $quantity
                ]);

            } catch (\Exception $e) {
                Log::error('Failed to reverse stock for a deleted refund item via API.', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Bir üründe hata olsa bile diğerlerini denemeye devam et, ama hatayı logla.
            }
        }
        
        Log::info('Finished stock reversal for deleted refunded items.', [
            'total_items_processed' => count($refundItems)
        ]);
    }

    private function getOrderCurrency($order, $orderType)
    {
        if ($orderType === 'shopier') {
            return $order['currency'] ?? 'TRY';
        } else {
            return $order->currency ?? 'TRY';
        }
    }
}
