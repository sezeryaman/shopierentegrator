<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderLineItem;
use App\Services\ShopierService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderController extends Controller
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
        $currentPage = $request->input('page', 1);
        $perPage = 25; // Sayfa başına 25 sipariş göster

        // Varsayılan tarih aralığı (son 1 ay)
        $defaultDateFrom = now()->subMonth()->format('Y-m-d');
        $defaultDateTo = now()->format('Y-m-d');

        // Filtreleme parametrelerini al
        $filters = [
            'order_type' => $request->get('order_type'),
            'status' => $request->get('status'),
            'payment_status' => $request->get('payment_status'),
            'payment_method' => $request->get('payment_method'),
            'personnel_id' => $request->get('personnel_id'),
            'customer_name' => $request->get('customer_name'),
            'order_id' => $request->get('order_id'),
            'date_from' => $request->get('date_from', $defaultDateFrom),
            'date_to' => $request->get('date_to', $defaultDateTo),
        ];

        // Tarih filtreleri kullanıcı tarafından değiştirildi mi kontrol et
        $userChangedDates = $request->has('date_from') || $request->has('date_to');

        $allOrders = collect();
        $totalOrders = 0;
        $totalPages = 1;

        // 1. Veritabanındaki siparişleri çek
        if (!$filters['order_type'] || in_array($filters['order_type'], ['store', 'internet'])) {
            $dbOrdersQuery = Order::whereIn('order_type', ['store', 'internet'])
                            ->orderByDesc('created_at');

            // Ödeme yöntemi filtresini yeni kolonlara göre uygula
            if (!empty($filters['payment_method'])) {
                $pm = $filters['payment_method'];
                $dbOrdersQuery->where(function($q) use ($pm) {
                    if ($pm === 'Nakit') {
                        $q->where('crash', '>', 0);
                    } elseif ($pm === 'Kredi Kartı' || $pm === 'Banka Kartı') {
                        $q->where('credit_card', '>', 0);
                    } elseif ($pm === 'Havale/EFT') {
                        $q->where('bank_transfer', '>', 0);
                    } elseif (strpos($pm, '+') !== false) {
                        // "Havale/EFT + Nakit" gibi birleştirilmiş gösterim için kaba kontrol
                        $parts = array_map('trim', explode('+', $pm));
                        foreach ($parts as $part) {
                            if ($part === 'Nakit') {
                                $q->where('crash', '>', 0);
                            } elseif ($part === 'Kredi Kartı' || $part === 'Banka Kartı') {
                                $q->where('credit_card', '>', 0);
                            } elseif ($part === 'Havale/EFT') {
                                $q->where('bank_transfer', '>', 0);
                            }
                        }
                    }
                });
            }

            // Tarih filtresi uygula (kullanıcı değiştirmediyse varsayılan 1 aylık)
            if (!$userChangedDates) {
                $dbOrdersQuery->whereBetween('created_at', [
                    $defaultDateFrom . ' 00:00:00',
                    $defaultDateTo . ' 23:59:59'
                ]);
            } else {
                // Kullanıcı tarih filtrelerini değiştirdiyse onları kullan
                if ($filters['date_from']) {
                    $dbOrdersQuery->where('created_at', '>=', $filters['date_from'] . ' 00:00:00');
                }
                if ($filters['date_to']) {
                    $dbOrdersQuery->where('created_at', '<=', $filters['date_to'] . ' 23:59:59');
                }
            }

            // Debug: Veritabanı sorgusunu test et
            $totalDbOrders = $dbOrdersQuery->count();
            \Log::info('Database Orders Count', [
                'total_db_orders' => $totalDbOrders,
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
                'user_changed_dates' => $userChangedDates
            ]);

            $dbOrders = $dbOrdersQuery->get();
            $dbOrdersData = $dbOrders;

            $dbOrders = collect($dbOrdersData)->map(function($order) {
                            // Kargo durumunu kontrol et
                            $shippingStatus = 'Kargo Yok';
                            $shippingBadge = 'bg-secondary';

                            // Mağaza siparişleri için özel durum
                            if ($order->order_type === 'store') {
                                $shippingStatus = 'Kargolandı';
                                $shippingBadge = 'bg-success';
                            } else {
                                // İnternet siparişleri için kargo kaydı kontrol et
                                $shipping = \App\Models\InternetOrderShipping::where('order_id', $order->id)->first();
                                if ($shipping) {
                                    if ($shipping->status === 'shipped') {
                                        $shippingStatus = 'Kargolandı';
                                        $shippingBadge = 'bg-success';
                                    } elseif ($shipping->status === 'pending') {
                                        $shippingStatus = 'Kargo Bekliyor';
                                        $shippingBadge = 'bg-warning';
                                    } else {
                                        $shippingStatus = 'Hazırlanıyor';
                                        $shippingBadge = 'bg-info';
                                    }
                                }
                            }

                            $paymentCash = (float) ($order->crash ?? $order->cash ?? 0);
                            $paymentCreditCard = (float) ($order->credit_card ?? 0);
                            $paymentBankTransfer = (float) ($order->bank_transfer ?? 0);

                            return [
                                'id' => 'DB-' . $order->id,
                                'order_type' => $order->order_type,
                                'date_created' => $order->created_at,
                                'customer_name' => $order->customer_first_name . ' ' . $order->customer_last_name,
                                'customer_phone' => $order->customer_phone,
                                'total' => $order->total,
                                'currency' => $order->currency,
                                'status' => $order->status,
                                'payment_status' => $order->is_paid ? 'paid' : 'unpaid',
                                'payment_method' => $order->payment_method_display,
                                'payment_cash' => $paymentCash,
                                'payment_credit_card' => $paymentCreditCard,
                                'payment_bank_transfer' => $paymentBankTransfer,
                                'source' => $order->source ?? '-',
                                'is_local' => true,
                                'personnel_name' => $order->personnel ? $order->personnel->name : 'Belirtilmemiş',
                                'personnel_id' => $order->personnel_id,
                                'local_order' => $order,
                                'shipping_status' => $shippingStatus,
                                'shipping_badge' => $shippingBadge
                            ];
                        });

            $allOrders = $allOrders->merge($dbOrders);
        }

        // 2. Shopier siparişlerini veritabanından çek (optimizasyonla senkron edilmiş)
        if (!$filters['order_type'] || $filters['order_type'] === 'shopier') {
            $shopierQuery = Order::where('order_type', 'shopier')->orderByDesc('date_created');

            if (!$userChangedDates) {
                $shopierQuery->whereBetween('date_created', [
                    $defaultDateFrom . ' 00:00:00',
                    $defaultDateTo . ' 23:59:59'
                ]);
            } else {
                if (!empty($filters['date_from'])) {
                    $shopierQuery->where('date_created', '>=', $filters['date_from'] . ' 00:00:00');
                }
                if (!empty($filters['date_to'])) {
                    $shopierQuery->where('date_created', '<=', $filters['date_to'] . ' 23:59:59');
                }
            }

            $shopierOrders = $shopierQuery->get()->map(function ($order) {
                $customerName = trim(($order->customer_first_name ?? '') . ' ' . ($order->customer_last_name ?? ''));
                return [
                    'id' => 'SH-' . $order->shopier_id,
                    'order_type' => 'shopier',
                    'date_created' => $order->date_created ?? $order->created_at,
                    'customer_name' => $customerName ?: 'Belirtilmemiş',
                    'customer_phone' => $order->customer_phone ?? 'Belirtilmemiş',
                    'total' => (float) $order->total,
                    'currency' => $order->currency ?? 'TRY',
                    'status' => $order->status ?? 'unfulfilled',
                    'payment_status' => $order->is_paid ? 'paid' : 'unpaid',
                    'payment_method' => $order->payment_method_display ?? 'Belirtilmemiş',
                    'payment_cash' => 0,
                    'payment_credit_card' => 0,
                    'payment_bank_transfer' => 0,
                    'source' => 'Shopier',
                    'is_local' => false,
                    'personnel_name' => 'Shopier Kullanıcısı',
                    'personnel_id' => 'shopier',
                    'shopier_order' => null,
                    'shipping_status' => 'Kargo Yok',
                    'shipping_badge' => 'bg-secondary',
                ];
            });

            $allOrders = $allOrders->merge($shopierOrders);
        }

        // 3. Tüm siparişleri tarihe göre sırala
        $allOrders = $allOrders->sortByDesc('date_created');

        // 4. Filtreleme uygula
        if ($filters['order_type']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                return $order['order_type'] === $filters['order_type'];
            });
        }

        if ($filters['status']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                return $order['status'] === $filters['status'];
            });
        }

        if ($filters['payment_status']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                return $order['payment_status'] === $filters['payment_status'];
            });
        }

        if ($filters['payment_method']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                // Sadece yerel (DB) siparişlerde yeni kırılım temelli filtre uygula
                if (!($order['is_local'] ?? false)) {
                    return false;
                }
                $display = (string) ($order['payment_method'] ?? '');
                $needle = (string) $filters['payment_method'];
                // Birleşik ödemelerde (örn: "Havale/EFT + Nakit") içeren kontrol
                return stripos($display, $needle) !== false;
            });
        }

        if ($filters['personnel_id']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                return $order['personnel_id'] === $filters['personnel_id'];
            });
        }

        if ($filters['customer_name']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                return stripos($order['customer_name'], $filters['customer_name']) !== false;
            });
        }

        if ($filters['order_id']) {
            $allOrders = $allOrders->filter(function($order) use ($filters) {
                return stripos($order['id'], $filters['order_id']) !== false;
            });
        }

        // Debug: Veri sayılarını logla
        $dbCount = 0;
        $apiCount = 0;

        if (!$filters['order_type'] || in_array($filters['order_type'], ['store', 'internet'])) {
            $dbCount = $dbOrders->count();
        }

        if (!$filters['order_type'] || $filters['order_type'] === 'shopier') {
            $apiCount = $shopierOrders->count();
        }

        // Toplam tutarı hesapla: Ödeme yöntemi filtresi varsa sadece o kalemin toplamı
        $paymentMethodForTotal = $filters['payment_method'] ?? null;
        if (in_array($paymentMethodForTotal, ['Nakit', 'Kredi Kartı', 'Havale/EFT'], true)) {
            $totalAmount = match ($paymentMethodForTotal) {
                'Nakit' => $allOrders->sum('payment_cash'),
                'Kredi Kartı' => $allOrders->sum('payment_credit_card'),
                'Havale/EFT' => $allOrders->sum('payment_bank_transfer'),
            };
        } else {
            $totalAmount = $allOrders->sum('total');
            $paymentMethodForTotal = null;
        }

        \Log::info('Orders Debug Info', [
            'total_orders' => $allOrders->count(),
            'total_amount' => $totalAmount,
            'db_orders_count' => $dbCount,
            'api_orders_count' => $apiCount,
            'user_changed_dates' => $userChangedDates,
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'filters' => $filters
        ]);

        // 5. Pagination uygula
        $totalOrders = $allOrders->count();
        $offset = ($currentPage - 1) * $perPage;
        $paginatedOrders = $allOrders->slice($offset, $perPage);

        // 6. Laravel pagination objesi oluştur
        $pagination = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedOrders,
            $totalOrders,
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );

        // Query parametrelerini pagination'a ekle
        $pagination->appends($request->query());

        // Personel listesini al (filtreleme için)
        $personnel = \App\Models\Personnel::orderBy('name')->get();

        // Shopier Kullanıcısı seçeneğini ekle
        $personnelOptions = $personnel->map(function($p) {
            return [
                'id' => $p->id,
                'name' => $p->name
            ];
        })->prepend([
            'id' => 'shopier',
            'name' => 'Shopier Kullanıcısı'
        ]);

        // Filtreleme seçenekleri
        $filterOptions = [
            'order_types' => [
                '' => 'Tüm Sipariş Türleri',
                'shopier' => 'Shopier',
                'store' => 'Mağaza',
                'internet' => 'İnternet'
            ],
            'statuses' => [
                '' => 'Tüm Durumlar',
                'fulfilled' => 'Tamamlandı',
                'unfulfilled' => 'Bekliyor'
            ],
            'payment_statuses' => [
                '' => 'Tüm Ödeme Durumları',
                'paid' => 'Ödendi',
                'unpaid' => 'Ödenmedi'
            ],
            'payment_methods' => [
                '' => 'Tüm Ödeme Yöntemleri',
                'Nakit' => 'Nakit',
                'Kredi Kartı' => 'Kredi Kartı',
                'Banka Kartı' => 'Banka Kartı',
                'Havale/EFT' => 'Havale/EFT',
                'Kapıda Ödeme' => 'Kapıda Ödeme'
            ]
        ];

        return view('orders.index', compact('paginatedOrders', 'pagination', 'filters', 'personnel', 'filterOptions', 'personnelOptions', 'userChangedDates', 'totalAmount', 'paymentMethodForTotal'));
    }

    /**
     * Shopier siparişlerini son 2 gün için senkronize et.
     */
    public function syncShopier()
    {
        try {
            \Artisan::call('shopier:sync-orders', ['--days' => 2]);
            $output = \Artisan::output();

            // Çıktıdan eklenen sipariş sayısını bul
            preg_match('/(\d+) yeni sipariş eklendi/', $output, $matches);
            $synced = $matches[1] ?? 0;

            if ((int) $synced > 0) {
                return back()->with('success', "Shopier'dan {$synced} yeni sipariş senkronize edildi.");
            }

            return back()->with('info', 'Shopier\'da yeni sipariş bulunamadı. Tüm siparişler güncel.');
        } catch (\Throwable $e) {
            Log::error('Shopier senkron hatası', ['error' => $e->getMessage()]);
            return back()->with('error', 'Shopier senkronizasyonu sırasında hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('orders.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        \Log::info('Sipariş kaydetme fonksiyonu çalıştı', $request->all());

        // selected_items'ı array'e çevir
        $selectedItems = $request->input('selected_items');
        if (is_string($selectedItems)) {
            $selectedItems = json_decode($selectedItems, true);
        }
        if (!is_array($selectedItems) || count($selectedItems) < 1) {
            \Log::error('selected_items boş veya array değil', ['selected_items' => $selectedItems]);
            return back()->withInput()->withErrors(['selected_items' => 'Sepete en az bir ürün eklemelisiniz.']);
        }

        try {
            // Sipariş türüne göre validation kuralları
            $validationRules = [
                'order_type' => 'required|in:store,internet',
                'customer_tc_no' => 'nullable|string|size:11',
                'customer_email' => 'nullable|email|max:255',
                'status' => 'required|in:fulfilled,unfulfilled',
                'source' => 'nullable|string',
                'is_paid' => 'boolean',
                'currency' => 'required|in:TRY,USD,EUR',
                'note' => 'nullable|string',
                'crash' => 'nullable|numeric|min:0',
                'credit_card' => 'nullable|numeric|min:0',
                'bank_transfer' => 'nullable|numeric|min:0',
            ];

            // İnternet siparişleri için zorunlu alanlar
            if ($request->input('order_type') === 'internet') {
                $validationRules['customer_first_name'] = 'required|string|max:255';
                $validationRules['customer_last_name'] = 'required|string|max:255';
                $validationRules['customer_phone'] = 'required|string|max:20';
                $validationRules['shipping_address'] = 'required|string';
                $validationRules['shipping_city'] = 'nullable|string|max:255';
                $validationRules['shipping_district'] = 'nullable|string|max:255';
            } else {
                // Mağaza siparişleri için opsiyonel alanlar
                $validationRules['customer_first_name'] = 'nullable|string|max:255';
                $validationRules['customer_last_name'] = 'nullable|string|max:255';
                $validationRules['customer_phone'] = 'nullable|string|max:20';
                $validationRules['shipping_address'] = 'nullable|string';
                $validationRules['shipping_city'] = 'nullable|string|max:255';
                $validationRules['shipping_district'] = 'nullable|string|max:255';
            }

            $validated = $request->validate($validationRules);

            // Kaynak verisini belirle - mağaza siparişleri için varsayılan olarak "Mağaza"
            $source = $validated['source'];
            if ($validated['order_type'] === 'store' && empty($source)) {
                $source = 'Mağaza';
            }

            // Sipariş oluştur
            $order = Order::create([
                'order_type' => $validated['order_type'],
                'customer_first_name' => $validated['customer_first_name'] ?? '',
                'customer_last_name' => $validated['customer_last_name'] ?? '',
                'customer_phone' => $validated['customer_phone'] ?? '',
                'customer_tc_no' => $validated['customer_tc_no'],
                'customer_email' => $validated['customer_email'],
                'currency' => $validated['currency'],
                'status' => $validated['status'],
                'source' => $source,
                'is_paid' => $validated['is_paid'] ?? false,
                'shipping_address' => $validated['shipping_address'] ?? '',
                'shipping_city' => $validated['shipping_city'] ?? '',
                'shipping_district' => $validated['shipping_district'] ?? '',
                'note' => $validated['note'],
                'total' => 0, // Başlangıçta 0, sonra hesaplanacak
                'personnel_id' => \Auth::id(),
                'crash' => (float) ($validated['crash'] ?? 0),
                'credit_card' => (float) ($validated['credit_card'] ?? 0),
                'bank_transfer' => (float) ($validated['bank_transfer'] ?? 0),
            ]);

            // Önce tüm ürünlerin stoklarını düş (sipariş kaydedilmeden önce)
            $stockUpdateResults = [];
            $total = 0;
            foreach ($selectedItems as $item) {
                // Barcode kaydını bul
                $barcodeRecord = \App\Models\Barcode::where('barcode', $item['barcode'])->first();
                
                // Stok düşürme işlemini yap
                if ($barcodeRecord) {
                    $stockResult = $this->updateProductStock($barcodeRecord, $item['quantity'], 'decrease');
                    $stockUpdateResults[] = [
                        'barcode' => $barcodeRecord,
                        'quantity' => $item['quantity'],
                        'success' => $stockResult
                    ];
                    
                    // Eğer stok düşürme başarısız olursa, daha önce düşürülen stokları geri ekle ve hata döndür
                    if (!$stockResult) {
                        \Log::error('Stok düşürme başarısız, daha önce düşürülen stoklar geri ekleniyor', [
                            'barcode' => $barcodeRecord->barcode,
                            'product_id' => $barcodeRecord->product_id
                        ]);
                        
                        // Daha önce başarılı olan stok düşürme işlemlerini geri al
                        foreach ($stockUpdateResults as $prevResult) {
                            if ($prevResult['success'] && $prevResult['barcode']) {
                                $this->updateProductStock($prevResult['barcode'], $prevResult['quantity'], 'increase');
                            }
                        }
                        
                        // Siparişi sil
                        try {
                            $order->delete();
                        } catch (\Exception $cleanupEx) {
                            \Log::error('Sipariş temizleme hatası (stok düşürme başarısız): ' . $cleanupEx->getMessage());
                        }
                        
                        return back()->withInput()->withErrors([
                            'stock_error' => 'Ürün stokları Shopier API\'den düşürülemedi. Lütfen tekrar deneyin veya sistem yöneticisine başvurun.'
                        ]);
                    }
                }
                
                $total += $item['quantity'] * $item['price'];
            }

            // Stok düşürme başarılı olduysa, sipariş ürünlerini ekle
            foreach ($selectedItems as $item) {
                // Barcode kaydını bul
                $barcodeRecord = \App\Models\Barcode::where('barcode', $item['barcode'])->first();
                // Orijinal fiyatı sepetteki original_price olarak al
                $originalPrice = $item['original_price'] ?? $item['price'];
                OrderLineItem::create([
                    'order_id' => $order->id,
                    'product_title' => $item['product_title'] ?? 'Ürün',
                    'product_type' => 'physical',
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'original_price' => $originalPrice,
                    'total' => $item['quantity'] * $item['price'],
                    'barcode' => $item['barcode'],
                    'image_url' => $item['image_url'] ?? '',
                    'supplier_id' => $barcodeRecord ? $barcodeRecord->supplier_id : null,
                ]);
            }

            // Ödeme kırılımı toplamı doğrulaması (işlemi durdur)
            $breakdownSum = ($order->crash ?? 0) + ($order->credit_card ?? 0) + ($order->bank_transfer ?? 0);
            if (abs($breakdownSum - $total) > 0.009) {
                // Oluşan kayıtları geri al
                try {
                    $order->lineItems()->delete();
                    $order->delete();
                } catch (\Exception $cleanupEx) {
                    \Log::error('Sipariş temizleme hatası (kırılım doğrulaması başarısız): ' . $cleanupEx->getMessage(), [
                        'order_id' => $order->id
                    ]);
                }
                return back()->withInput()->withErrors([
                    'payment_breakdown' => 'Ödeme kırılımı toplamı (' . number_format($breakdownSum, 2) . ') sipariş toplamına (' . number_format($total, 2) . ') eşit olmalıdır.'
                ]);
            }

            // Sipariş toplamını güncelle
            $order->update([
                'subtotal' => $total,
                'total' => $total
            ]);

            // Tüm sipariş türleri için thermal receipt popup'ı göster
            try {
                // Thermal receipt URL'sini oluştur (7cm fiş yazıcısı)
                $receiptUrl = route('orders.receipt-thermal', $order->id);

                // Başarı mesajı ile birlikte makbuz URL'sini döndür
                return redirect()->route('orders.index')
                    ->with('success', 'Sipariş başarıyla eklendi.')
                    ->with('show_receipt_popup', true)
                    ->with('receipt_url', $receiptUrl);
            } catch (\Exception $e) {
                \Log::error('PDF oluşturma hatası', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
                return redirect()->route('orders.index')->with('success', 'Sipariş başarıyla eklendi. PDF oluşturulamadı.');
            }
        } catch (\Exception $e) {
            \Log::error('Sipariş kaydetme hatası', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);
            return back()->withInput()->withErrors(['error' => 'Sipariş kaydedilirken bir hata oluştu: ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id) 
    {

        // ID'nin Shopier siparişi olup olmadığını kontrol et
        if (str_starts_with($id, 'SH-')) {
            $shopierId = str_replace('SH-', '', $id);

            $dbOrder = Order::where('order_type', 'shopier')->where('shopier_id', $shopierId)->with('lineItems')->first();

            if (!$dbOrder) {
                return redirect()->route('orders.index')->with('error', 'Shopier siparişi bulunamadı.');
            }

            $order = $this->shopierOrderFromDbToApiFormat($dbOrder);

            $existingRefund = \App\Models\Refund::where('order_id', $shopierId)
                                                ->where('order_type', 'shopier')
                                                ->first();
            $existingShipping = \App\Models\InternetOrderShipping::where('order_id', $id)->first();

            return view('orders.show', [
                'order' => $order,
                'isShopier' => true,
                'orderId' => $id,
                'existingRefund' => $existingRefund,
                'existingShipping' => $existingShipping,
                'shopierService' => $this->shopierService
            ]);
        } else {
            // Yerel sipariş
            $order = Order::with('lineItems.supplier', 'personnel')->find($id);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Sipariş bulunamadı.');
            }

            // Mevcut iade kontrolü
            $existingRefund = \App\Models\Refund::where('order_id', $order->id)
                                                ->where('order_type', 'local')
                                                ->first();

            // Mevcut kargo kontrolü
            $existingShipping = \App\Models\InternetOrderShipping::where('order_id', $order->id)->first();

            return view('orders.show', [
                'order' => $order,
                'isShopier' => false,
                'orderId' => $id,
                'existingRefund' => $existingRefund,
                'existingShipping' => $existingShipping,
                'shopierService' => $this->shopierService
            ]);
        }
    }

    /**
     * Veritabanındaki Shopier siparişini show view'ının beklediği API formatına çevirir.
     */
    private function shopierOrderFromDbToApiFormat(Order $dbOrder): array
    {
        $lineItems = [];
        foreach ($dbOrder->lineItems as $row) {
            $selection = [];
            if (!empty($row->selection_title) || !empty($row->variation_title)) {
                $selection[] = [
                    'title' => $row->selection_title ?? $row->variation_title ?? '-',
                    'variationTitle' => $row->variation_title ?? $row->selection_title ?? '',
                ];
            }
            $lineItems[] = [
                'productId' => $row->product_id,
                'product_id' => $row->product_id,
                'selection_id' => $row->selection_id,
                'barcode' => $row->barcode,
                'title' => $row->product_title,
                'product_title' => $row->product_title,
                'product_type' => $row->product_type,
                'type' => $row->product_type,
                'quantity' => (int) $row->quantity,
                'qty' => (int) $row->quantity,
                'price' => (float) $row->price,
                'unit_price' => (float) $row->price,
                'total' => (float) $row->total,
                'subtotal' => (float) $row->total,
                'original_price' => $row->original_price ? (float) $row->original_price : null,
                'selection' => $selection,
            ];
        }

        $ship = [
            'firstName' => $dbOrder->customer_first_name ?? '',
            'lastName' => $dbOrder->customer_last_name ?? '',
            'phone' => $dbOrder->customer_phone ?? '',
            'email' => $dbOrder->customer_email ?? '',
            'address' => $dbOrder->shipping_address ?? '',
            'city' => $dbOrder->shipping_city ?? '',
            'district' => $dbOrder->shipping_district ?? '',
            'state' => $dbOrder->shipping_state ?? '',
            'postcode' => $dbOrder->shipping_postcode ?? '',
            'country' => $dbOrder->shipping_country ?? '',
        ];

        return [
            'id' => $dbOrder->shopier_id,
            'dateCreated' => $dbOrder->date_created,
            'status' => $dbOrder->status ?? 'unfulfilled',
            'paymentStatus' => $dbOrder->payment_status ?? 'unpaid',
            'paymentMethod' => $dbOrder->payment_method ?? '',
            'currency' => $dbOrder->currency ?? 'TRY',
            'installments' => $dbOrder->installments ?? null,
            'totals' => [
                'subtotal' => (float) ($dbOrder->subtotal ?? 0),
                'shipping' => (float) ($dbOrder->shipping ?? 0),
                'discount' => (float) ($dbOrder->discount ?? 0),
                'total' => (float) ($dbOrder->total ?? 0),
            ],
            'shippingInfo' => $ship,
            'lineItems' => $lineItems,
            'items' => $lineItems,
            'products' => $lineItems,
            'fulfillments' => [],
            'note' => $dbOrder->note ?? '',
        ];
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order)
    {
        // Mevcut sipariş ürünlerini çek
        $orderItems = $order->lineItems;

        return view('orders.edit', compact('order', 'orderItems'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        \Log::info('Sipariş güncelleme fonksiyonu çalıştı', [
            'order_id' => $order->id,
            'request_data' => $request->all(),
            'method' => $request->method(),
            'url' => $request->url()
        ]);

        // selected_items'ı array'e çevir
        $selectedItems = $request->input('selected_items');
        if (is_string($selectedItems)) {
            $selectedItems = json_decode($selectedItems, true);
        }
        if (!is_array($selectedItems) || count($selectedItems) < 1) {
            \Log::error('selected_items boş veya array değil', ['selected_items' => $selectedItems]);
            return back()->withInput()->withErrors(['selected_items' => 'Sepete en az bir ürün eklemelisiniz.']);
        }

        // Sipariş türüne göre validation kuralları
        $validationRules = [
            'order_type' => 'required|in:store,internet',
            'customer_tc_no' => 'nullable|string|size:11',
            'customer_email' => 'nullable|email|max:255',
            'status' => 'required|in:fulfilled,unfulfilled',
            'source' => 'nullable|string',
            'is_paid' => 'boolean',
            'currency' => 'required|in:TRY,USD,EUR',
            'note' => 'nullable|string',
            'crash' => 'nullable|numeric|min:0',
            'credit_card' => 'nullable|numeric|min:0',
            'bank_transfer' => 'nullable|numeric|min:0',
        ];

        // İnternet siparişleri için zorunlu alanlar
        if ($request->input('order_type') === 'internet') {
            $validationRules['customer_first_name'] = 'required|string|max:255';
            $validationRules['customer_last_name'] = 'required|string|max:255';
            $validationRules['customer_phone'] = 'required|string|max:20';
            $validationRules['shipping_address'] = 'required|string';
            $validationRules['shipping_city'] = 'required|string|max:255';
            $validationRules['shipping_district'] = 'required|string|max:255';
        } else {
            // Mağaza siparişleri için opsiyonel alanlar
            $validationRules['customer_first_name'] = 'nullable|string|max:255';
            $validationRules['customer_last_name'] = 'nullable|string|max:255';
            $validationRules['customer_phone'] = 'nullable|string|max:20';
            $validationRules['shipping_address'] = 'nullable|string';
            $validationRules['shipping_city'] = 'nullable|string|max:255';
            $validationRules['shipping_district'] = 'nullable|string|max:255';
        }

        $validated = $request->validate($validationRules);

        // Önce yeni toplamı hesapla ve ödeme kırılımını doğrula (yan etkilerden önce)
        $prospectiveTotal = 0;
        foreach ($selectedItems as $it) {
            $prospectiveTotal += ((float) ($it['quantity'] ?? 0)) * ((float) ($it['price'] ?? 0));
        }
        $breakdownSum = (float) ($validated['crash'] ?? 0) + (float) ($validated['credit_card'] ?? 0) + (float) ($validated['bank_transfer'] ?? 0);
        if (abs($breakdownSum - $prospectiveTotal) > 0.009) {
            return back()->withInput()->withErrors([
                'payment_breakdown' => 'Ödeme kırılımı toplamı (' . number_format($breakdownSum, 2) . ') sipariş toplamına (' . number_format($prospectiveTotal, 2) . ') eşit olmalıdır.'
            ]);
        }

        // Sipariş bilgilerini güncelle
        $order->update([
            'order_type' => $validated['order_type'],
            'customer_first_name' => $validated['customer_first_name'] ?? '',
            'customer_last_name' => $validated['customer_last_name'] ?? '',
            'customer_phone' => $validated['customer_phone'] ?? '',
            'customer_tc_no' => $validated['customer_tc_no'],
            'customer_email' => $validated['customer_email'],
            'status' => $validated['status'],
            'source' => $validated['source'],
            'is_paid' => $validated['is_paid'] ?? false,
            'currency' => $validated['currency'],
            'shipping_address' => $validated['shipping_address'] ?? '',
            'shipping_city' => $validated['shipping_city'] ?? '',
            'shipping_district' => $validated['shipping_district'] ?? '',
            'note' => $validated['note'],
            'crash' => (float) ($validated['crash'] ?? 0),
            'credit_card' => (float) ($validated['credit_card'] ?? 0),
            'bank_transfer' => (float) ($validated['bank_transfer'] ?? 0),
        ]);

                    // Mevcut ürünlerin stoklarını geri ekle
            foreach ($order->lineItems as $item) {
                $barcodeRecord = \App\Models\Barcode::where('barcode', $item->barcode)->first();
                if ($barcodeRecord) {
                    $this->updateProductStock($barcodeRecord, $item->quantity, 'increase');
                }
            }

        // Mevcut ürünleri sil
        $order->lineItems()->delete();

        // Yeni ürünleri ekle
        $total = 0;
        foreach ($selectedItems as $item) {
            // Barcode kaydını bul
            $barcodeRecord = \App\Models\Barcode::where('barcode', $item['barcode'])->first();
            // Orijinal fiyatı sepetteki original_price olarak al
            $originalPrice = $item['original_price'] ?? $item['price'];
            OrderLineItem::create([
                'order_id' => $order->id,
                'product_title' => $item['product_title'] ?? 'Ürün',
                'product_type' => 'physical',
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'original_price' => $originalPrice,
                'total' => $item['quantity'] * $item['price'],
                'barcode' => $item['barcode'],
                'supplier_id' => $barcodeRecord ? $barcodeRecord->supplier_id : null,
                'image_url' => $item['product_image'] ?? ($item['image_url'] ?? ''),
            ]);

            // Yeni ürünlerin stoklarını düş
            if ($barcodeRecord) {
                $this->updateProductStock($barcodeRecord, $item['quantity'], 'decrease');
            }

            $total += $item['quantity'] * $item['price'];
        }

        // Sipariş toplamını güncelle
        $order->update([
            'subtotal' => $total,
            'total' => $total
        ]);

        return redirect()->route('orders.index')->with('success', 'Sipariş başarıyla güncellendi.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        // İade kontrolü
        $existingRefund = \App\Models\Refund::where('order_id', $order->id)
                                            ->where('order_type', 'local')
                                            ->first();

        if ($existingRefund) {
            return redirect()->route('orders.show', $order->id)->with('error', 'Bu siparişe ait iade işlemi bulunduğu için silinemez. Önce iade işlemini silmelisiniz.');
        }

        // Kargo kontrolü
        $existingShipping = \App\Models\InternetOrderShipping::where('order_id', $order->id)->first();

        if ($existingShipping) {
            return redirect()->route('orders.show', $order->id)->with('error', 'Bu siparişe ait kargo işlemi bulunduğu için silinemez. Önce kargo işlemini silmelisiniz.');
        }

        try {
            DB::beginTransaction();

            // Sipariş ürünlerini al ve stokları geri ekle
            $lineItems = $order->lineItems;
            foreach ($lineItems as $lineItem) {
                // Barcode kaydını bul
                $barcodeRecord = \App\Models\Barcode::where('barcode', $lineItem->barcode)->first();

                if ($barcodeRecord) {
                    $this->updateProductStock($barcodeRecord, $lineItem->quantity, 'increase');
                }
            }

            // Siparişe bağlı ürün kalemlerini sil
            $order->lineItems()->delete();

            // Siparişi sil
            $order->delete();

            DB::commit();

            return redirect()->route('orders.index')->with('success', 'Sipariş başarıyla silindi ve stoklar geri eklendi.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sipariş silinirken hata oluştu: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->route('orders.index')->with('error', 'Sipariş silinirken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Mark an order as fulfilled.
     *
     * @param  mixed $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function fulfill($id)
    {
        try {
            // Check if it's a Shopier order
            if (strpos($id, 'SH-') === 0) {
                $shopierOrderId = substr($id, 3);

                // Call Shopier API to update status
                $result = $this->shopierService->updateOrderStatus($shopierOrderId, 'fulfilled');

                if (!$result) {
                    throw new \Exception('Shopier API üzerinden sipariş durumu güncellenemedi.');
                }

                return back()->with('success', 'Shopier siparişi başarıyla "Tamamlandı" olarak işaretlendi.');
            } else {
                $order = Order::findOrFail($id);
                $order->status = 'fulfilled';
                $order->save();

                return back()->with('success', 'Sipariş başarıyla "Tamamlandı" olarak işaretlendi.');
            }
        } catch (\Exception $e) {
            Log::error('Sipariş kapatılırken hata: ' . $e->getMessage(), ['order_id' => $id]);
            return back()->with('error', 'Sipariş kapatılırken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Shopier siparişlerini göster
     */
    public function shopierOrders(Request $request)
    {
        $page = $request->get('page', 1);
        $orders = $this->shopierService->getOrders(20, $page);
        return view('orders.shopier', compact('orders'));
    }

    /**
     * Siparişe ürün ekleme formu
     */
    public function addLineItem($orderId)
    {
        $order = Order::findOrFail($orderId);
        $products = $this->shopierService->getProducts(100); // Shopier ürünleri
        return view('orders.add-line-item', compact('order', 'products'));
    }

    /**
     * Siparişe ürün ekleme
     */
    public function storeLineItem(Request $request, $orderId)
    {
        $request->validate([
            'product_title' => 'required|string',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'original_price' => 'required|numeric|min:0',
            'barcode' => 'required|string',
        ]);

        $order = Order::findOrFail($orderId);

        $lineItem = new OrderLineItem([
            'order_id' => $orderId,
            'product_title' => $request->product_title,
            'product_type' => $request->product_type ?? 'physical',
            'quantity' => $request->quantity,
            'price' => $request->price,
            'original_price' => $request->original_price ?? $request->price,
            'total' => $request->quantity * $request->price,
            'barcode' => $request->barcode,
        ]);

        $lineItem->save();

        // Shopier stoklarını düş
        $barcodeRecord = \App\Models\Barcode::where('barcode', $request->barcode)->first();
        if ($barcodeRecord) {
            $this->updateProductStock($barcodeRecord, $request->quantity, 'decrease');
        }

        // Sipariş toplamını güncelle
        $order->updateTotal();

        return redirect()->route('orders.show', $orderId)->with('success', 'Ürün başarıyla eklendi.');
    }

    /**
     * Siparişten ürün silme
     */
    public function deleteLineItem($orderId, $lineItemId)
    {
        $lineItem = OrderLineItem::where('order_id', $orderId)->findOrFail($lineItemId);

        // Shopier stoklarını geri ekle
        $barcodeRecord = \App\Models\Barcode::where('barcode', $lineItem->barcode)->first();
        if ($barcodeRecord) {
            $this->updateProductStock($barcodeRecord, $lineItem->quantity, 'increase');
        }

        $lineItem->delete();

        // Sipariş toplamını güncelle
        $order = Order::findOrFail($orderId);
        $order->updateTotal();

        return redirect()->route('orders.show', $orderId)->with('success', 'Ürün başarıyla silindi.');
    }

    public function searchBarcode(Request $request)
    {
        $barcode = $request->get('barcode');
        \Log::info('Barcode arama başladı', ['barcode' => $barcode]);

        if (!$barcode) {
            \Log::warning('Barcode boş geldi');
            return response()->json(['error' => 'Barcode gerekli'], 400);
        }

        // LIKE ile çoklu arama
        \Log::info('Veritabanında barcode LIKE ile aranıyor', ['barcode' => $barcode]);
        $barcodeRecords = \App\Models\Barcode::where('barcode', 'like', '%' . $barcode . '%')->limit(5)->get();

        if ($barcodeRecords->isEmpty()) {
            \Log::warning('Barcode veritabanında bulunamadı', ['barcode' => $barcode]);
            return response()->json(['error' => 'Barcode bulunamadı'], 404);
        }

        $results = [];
        $skippedParentCount = 0;
        foreach ($barcodeRecords as $barcodeRecord) {
            try {
                // Ana ürünse ve varyantları varsa sepete eklenmemeli
                if ($barcodeRecord->product_type === 'product') {
                    $hasVariants = \App\Models\Barcode::where('product_id', $barcodeRecord->product_id)
                        ->where('product_type', 'variant')
                        ->exists();

                    if ($hasVariants) {
                        $skippedParentCount++;
                        continue;
                    }
                }

                // Shopier API'den ürün bilgilerini çek
                \Log::info('Shopier API\'den ürün bilgileri çekiliyor', ['product_id' => $barcodeRecord->product_id]);
                $productData = $this->shopierService->getProduct($barcodeRecord->product_id);

                // Eğer bu bir varyant ise, parent ürünü de çek
                if ($barcodeRecord->product_type === 'variant' && isset($productData['parentId'])) {
                    $parentProduct = $this->shopierService->getProduct($productData['parentId']);
                    $productData['parentProduct'] = $parentProduct;
                }

                // Güncel stok miktarını Shopier API'sinden al
                $stock = 0;
                if ($barcodeRecord->product_type === 'product') {
                    // Ana ürün stoku
                    $stock = $productData['stockQuantity'] ?? 0;
                    \Log::info('Ana ürün stoku alındı', [
                        'product_id' => $barcodeRecord->product_id,
                        'stock' => $stock,
                        'product_stock' => $productData['stockQuantity'] ?? 'N/A'
                    ]);
                } elseif ($barcodeRecord->product_type === 'variant') {
                    // Varyant stoku - variation_id'yi parçala
                    $variationParts = explode('_', $barcodeRecord->variation_id);
                    if (count($variationParts) === 2) {
                        $variationId = $variationParts[0];
                        $selectionId = $variationParts[1];

                        \Log::info('Varyant stok arama başladı', [
                            'variation_id' => $barcodeRecord->variation_id,
                            'parsed_variation_id' => $variationId,
                            'parsed_selection_id' => $selectionId,
                            'total_variants' => count($productData['variants'] ?? [])
                        ]);

                        // Varyantları kontrol et
                        if (!empty($productData['variants'])) {
                            foreach ($productData['variants'] as $index => $variant) {
                                // Varyant ID'lerini farklı formatlarda kontrol et
                                $variantVariationId = $variant['variationId'][0] ?? $variant['variationId'] ?? null;
                                $variantSelectionId = $variant['selectionId'][0] ?? $variant['selectionId'] ?? null;

                                \Log::info('Varyant kontrol ediliyor', [
                                    'variant_index' => $index,
                                    'variant_variation_id' => $variantVariationId,
                                    'variant_selection_id' => $variantSelectionId,
                                    'variant_stock' => $variant['stockQuantity'] ?? 'N/A',
                                    'variant_data' => $variant,
                                    'matches' => ($variantVariationId === $variationId && $variantSelectionId === $selectionId) ? 'YES' : 'NO'
                                ]);

                                if ($variantVariationId === $variationId && $variantSelectionId === $selectionId) {
                                    $stock = $variant['stockQuantity'] ?? 0;
                                    \Log::info('Varyant stoku bulundu', [
                                        'variation_id' => $barcodeRecord->variation_id,
                                        'stock' => $stock
                                    ]);
                                    break;
                                }
                            }
                        }

                        // Eğer stok bulunamadıysa, tüm varyantları logla
                        if ($stock === 0) {
                            \Log::warning('Varyant stoku bulunamadı', [
                                'variation_id' => $barcodeRecord->variation_id,
                                'all_variants' => $productData['variants'] ?? []
                            ]);
                        }
                    }
                }

                \Log::info('Final stok bilgisi', [
                    'barcode' => $barcodeRecord->barcode,
                    'product_type' => $barcodeRecord->product_type,
                    'variation_id' => $barcodeRecord->variation_id,
                    'final_stock' => $stock
                ]);

                $results[] = [
                    'barcode' => $barcodeRecord,
                    'product' => $productData,
                    'stock' => $stock
                ];
            } catch (\Exception $e) {
                \Log::error('Barcode arama hatası', [
                    'barcode' => $barcodeRecord->barcode,
                    'product_id' => $barcodeRecord->product_id,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
            }
        }

        if (empty($results)) {
            if ($skippedParentCount > 0) {
                return response()->json(['error' => 'Bu barkod varyantlı bir ana ürüne ait. Lütfen varyant barkodunu kullanın.'], 400);
            }
            return response()->json(['error' => 'Eşleşen ürün bulunamadı'], 404);
        }

        return response()->json([
            'success' => true,
            'results' => $results
        ]);
    }

    private function convertShopierPaymentMethod($method)
    {
        $conversion = [
            'creditCard' => 'Kredi Kartı',
            'debitCard' => 'Banka Kartı',
            'cash' => 'Nakit',
            'bankTransfer' => 'Havale/EFT',
            'atDoor' => 'Kapıda Ödeme',
            'credit_card' => 'Kredi Kartı',
            'debit_card' => 'Banka Kartı',
            'bank_transfer' => 'Havale/EFT',
            'online' => 'Online Ödeme'
        ];

        return $conversion[$method] ?? $method ?? 'Belirtilmemiş';
    }

    /**
     * Sipariş makbuzu görüntüle
     */
    public function showReceipt($id)
    {
        // ID'nin Shopier siparişi olup olmadığını kontrol et
        if (str_starts_with($id, 'SH-')) {
            // Shopier siparişi
            $shopierId = str_replace('SH-', '', $id);
            $order = $this->shopierService->getOrder($shopierId);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Shopier siparişi bulunamadı.');
            }

            // Shopier sipariş ürünlerini hazırla
            $items = [];
            $lineItems = $order['lineItems'] ?? $order['items'] ?? $order['products'] ?? [];

            foreach ($lineItems as $item) {
                $productId = $item['productId'] ?? $item['id'] ?? $item['product_id'] ?? '-';
                $title = $item['title'] ?? $item['name'] ?? $item['product_title'] ?? 'Ürün Adı Alınamadı';
                $quantity = $item['quantity'] ?? $item['qty'] ?? 1;
                $price = $item['price'] ?? $item['unit_price'] ?? 0;
                $total = $item['total'] ?? $item['subtotal'] ?? ($quantity * $price);

                $items[] = [
                    'product_title' => $title,
                    'barcode' => $productId, // Shopier'de barkod yok, product ID kullan
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $total
                ];
            }

            // PDF için veri hazırla
            $orderData = [
                'order_id' => $order['id'] ?? $shopierId,
                'customer_name' => ($order['shippingInfo']['firstName'] ?? '') . ' ' . ($order['shippingInfo']['lastName'] ?? ''),
                'customer_phone' => $order['shippingInfo']['phone'] ?? '',
                'shipping_address' => $order['shippingInfo']['address'] ?? '',
                'total' => $order['totals']['total'] ?? 0,
                'currency' => $order['currency'] ?? 'TRY',
                'created_at' => isset($order['dateCreated']) ? \Carbon\Carbon::parse($order['dateCreated'])->format('d.m.Y H:i') : now()->format('d.m.Y H:i'),
                'items' => $items
            ];
        } else {
            // Yerel sipariş kontrolü
            $order = Order::with('lineItems')->find($id);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Sipariş bulunamadı.');
            }

            // Sipariş ürünlerini hazırla
            $items = [];
            foreach ($order->lineItems as $lineItem) {
                $items[] = [
                    'product_title' => $lineItem->product_title,
                    'barcode' => $lineItem->barcode,
                    'quantity' => $lineItem->quantity,
                    'price' => $lineItem->price,
                    'total' => $lineItem->total
                ];
            }

            // PDF için veri hazırla
            $orderData = [
                'order_id' => $order->id,
                'customer_name' => $order->customer_first_name . ' ' . $order->customer_last_name,
                'customer_phone' => $order->customer_phone,
                'shipping_address' => $order->shipping_address,
                'total' => $order->total,
                'currency' => $order->currency,
                'created_at' => $order->created_at->format('d.m.Y H:i'),
                'items' => $items
            ];
        }

        // PDF oluştur ve stream olarak döndür
        $pdf = Pdf::loadView('orders.receipt', $orderData);
        $pdf->setPaper('A4');
        $pdf->setOptions(['defaultFont' => 'DejaVu Sans']);

        return $pdf->stream('siparis-makbuzu-' . $id . '.pdf');
    }

    /**
     * 7cm genişliğinde fiş yazıcısı için makbuz görüntüle
     */
    public function showReceiptThermal($id)
    {
        // ID'nin Shopier siparişi olup olmadığını kontrol et
        if (str_starts_with($id, 'SH-')) {
            // Shopier siparişi
            $shopierId = str_replace('SH-', '', $id);
            $order = $this->shopierService->getOrder($shopierId);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Shopier siparişi bulunamadı.');
            }

            // Shopier sipariş ürünlerini hazırla
            $items = [];
            $lineItems = $order['lineItems'] ?? $order['items'] ?? $order['products'] ?? [];

            foreach ($lineItems as $item) {
                $productId = $item['productId'] ?? $item['id'] ?? $item['product_id'] ?? '-';
                $title = $item['title'] ?? $item['name'] ?? $item['product_title'] ?? 'Ürün Adı Alınamadı';
                $quantity = $item['quantity'] ?? $item['qty'] ?? 1;
                $price = $item['price'] ?? $item['unit_price'] ?? 0;
                $total = $item['total'] ?? $item['subtotal'] ?? ($quantity * $price);

                $items[] = [
                    'product_title' => $title,
                    'barcode' => $productId, // Shopier'de barkod yok, product ID kullan
                    'quantity' => $quantity,
                    'price' => $price,
                    'total' => $total
                ];
            }

            // PDF için veri hazırla
            $orderData = [
                'order_id' => $order['id'] ?? $shopierId,
                'customer_name' => ($order['shippingInfo']['firstName'] ?? '') . ' ' . ($order['shippingInfo']['lastName'] ?? ''),
                'customer_phone' => $order['shippingInfo']['phone'] ?? '',
                'shipping_address' => $order['shippingInfo']['address'] ?? '',
                'total' => $order['totals']['total'] ?? 0,
                'currency' => $order['currency'] ?? 'TRY',
                'created_at' => isset($order['dateCreated']) ? \Carbon\Carbon::parse($order['dateCreated'])->format('d.m.Y H:i') : now()->format('d.m.Y H:i'),
                'items' => $items
            ];
        } else {
            // Yerel sipariş kontrolü
            $order = Order::with('lineItems')->find($id);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Sipariş bulunamadı.');
            }

            // Sipariş ürünlerini hazırla
            $items = [];
            foreach ($order->lineItems as $lineItem) {
                $items[] = [
                    'product_title' => $lineItem->product_title,
                    'barcode' => $lineItem->barcode,
                    'quantity' => $lineItem->quantity,
                    'price' => $lineItem->price,
                    'total' => $lineItem->total
                ];
            }

            // PDF için veri hazırla
            $orderData = [
                'order_id' => $order->id,
                'customer_name' => $order->customer_first_name . ' ' . $order->customer_last_name,
                'customer_phone' => $order->customer_phone,
                'shipping_address' => $order->shipping_address,
                'total' => $order->total,
                'currency' => $order->currency,
                'created_at' => $order->created_at->format('d.m.Y H:i'),
                'items' => $items
            ];
        }

        // 72mm genişliğinde PDF oluştur ve stream olarak döndür
        $pdf = Pdf::loadView('orders.receipt-thermal', $orderData);
        $pdf->setPaper([0, 0, 204, 595], 'portrait'); // 72mm = 204px
        $pdf->setOptions(['defaultFont' => 'DejaVu Sans']);

        return $pdf->stream('fis-' . $id . '.pdf');
    }

    /**
     * Ürün stoğunu güvenli bir şekilde güncelle
     */
    private function updateProductStock($barcodeRecord, $quantity, $action)
    {
        try {
            \Log::info('Stok güncelleme başlatılıyor', [
                'barcode' => $barcodeRecord->barcode,
                'product_id' => $barcodeRecord->product_id,
                'product_type' => $barcodeRecord->product_type,
                'variation_id' => $barcodeRecord->variation_id,
                'quantity' => $quantity,
                'action' => $action
            ]);

            $result = $this->shopierService->updateStock([
                'product_id' => $barcodeRecord->product_id,
                'product_type' => $barcodeRecord->product_type,
                'variation_id' => $barcodeRecord->variation_id,
                'quantity' => $quantity,
                'action' => $action,
            ]);

            if ($result) {
                \Log::info('Stok güncelleme başarılı', [
                    'barcode' => $barcodeRecord->barcode,
                    'quantity' => $quantity,
                    'action' => $action
                ]);
                return true;
            } else {
                \Log::error('Stok güncelleme başarısız - Shopier API false döndü', [
                    'barcode' => $barcodeRecord->barcode,
                    'quantity' => $quantity,
                    'action' => $action
                ]);
                return false;
            }
        } catch (\Exception $e) {
            \Log::error('Stok güncelleme hatası', [
                'barcode' => $barcodeRecord->barcode,
                'quantity' => $quantity,
                'action' => $action,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Exception durumunda false döndür, çağıran metod kontrol edecek
            return false;
        }
    }

    /**
     * Sipariş makbuzu PDF'i oluştur
     */
    private function generateOrderReceiptPdf($order, $selectedItems)
    {
        // PDF için veri hazırla
        $orderData = [
            'order_id' => $order->id,
            'customer_name' => $order->customer_first_name . ' ' . $order->customer_last_name,
            'customer_phone' => $order->customer_phone,
            'shipping_address' => $order->shipping_address,
            'total' => $order->total,
            'currency' => $order->currency,
            'created_at' => $order->created_at->format('d.m.Y H:i'),
            'items' => $selectedItems
        ];

        // PDF oluştur
        $pdf = Pdf::loadView('orders.receipt', $orderData);
        $pdf->setPaper('A4');
        $pdf->setOptions(['defaultFont' => 'DejaVu Sans']);

        return $pdf;
    }

    /**
     * Kargo barkodu yazdırma
     */
    public function printShippingLabel($id, Request $request)
    {
        // ID'nin Shopier siparişi olup olmadığını kontrol et
        if (str_starts_with($id, 'SH-')) {
            // Shopier siparişi
            $shopierId = str_replace('SH-', '', $id);
            $order = $this->shopierService->getOrder($shopierId);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Shopier siparişi bulunamadı.');
            }

            $isShopier = true;
            $orderId = $id;
        } else {
            // Yerel sipariş
            $order = Order::find($id);

            if (!$order) {
                return redirect()->route('orders.index')->with('error', 'Sipariş bulunamadı.');
            }

            $isShopier = false;
            $orderId = $id;
        }

        // Kargo işlemi kontrolü (opsiyonel)
        $shipping = \App\Models\InternetOrderShipping::where('order_id', $orderId)->first();
        if (!$shipping) {
            // Kargo kaydı yoksa boş bir shipping objesi oluştur
            $shipping = new \stdClass();
            $shipping->tracking_number = 'N/A';
        }

        // Ödeme türü ve tutarı al
        $paymentType = $request->input('payment_type', 'prepaid'); // prepaid veya cod
        $codAmount = $request->input('cod_amount', 0);

        // Müşteri bilgilerini al
        if ($isShopier) {
            $customerName = ($order['shippingInfo']['firstName'] ?? '') . ' ' . ($order['shippingInfo']['lastName'] ?? '');
            $customerPhone = $order['shippingInfo']['phone'] ?? '';
            $customerAddress = $order['shippingInfo']['address'] ?? '';
            $customerCity = $order['shippingInfo']['city'] ?? '';
            $customerDistrict = $order['shippingInfo']['district'] ?? '';
            $total = $order['totals']['total'] ?? 0;
        } else {
            $customerName = $order->customer_first_name . ' ' . $order->customer_last_name;
            $customerPhone = $order->customer_phone;
            $customerAddress = $order->shipping_address;
            $customerCity = '';
            $customerDistrict = '';
            $total = $order->total;
        }

        // Ödeme bilgisi
        $paymentInfo = $paymentType === 'cod' ? "Kapıda Ödeme (" . number_format($codAmount ?: $total, 2) . " TL)" : "Peşin";

        try {
            // PDF oluştur - etiket yazıcısı için 50mm x 30mm boyutunda
            $pdf = Pdf::loadView('orders.shipping-label-thermal', [
                'customerName' => $customerName,
                'customerPhone' => $customerPhone,
                'customerAddress' => $customerAddress,
                'customerCity' => $customerCity,
                'customerDistrict' => $customerDistrict,
                'paymentInfo' => $paymentInfo,
                'orderId' => $orderId,
                'shipping' => $shipping
            ]);
            $pdf->setPaper([0, 0, 141, 85], 'portrait'); // 50mm x 30mm = 141 x 85 points
            $pdf->setOptions(['defaultFont' => 'DejaVu Sans']);

            \Log::info('Etiket yazıcısı PDF oluşturuldu', [
                'order_id' => $orderId,
                'payment_type' => $paymentType,
                'cod_amount' => $codAmount
            ]);

            return $pdf->stream('kargo-etiketi-' . $orderId . '.pdf');
        } catch (\Exception $e) {
            \Log::error('PDF oluşturma hatası', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return redirect()->route('orders.show', $orderId)->with('error', 'PDF oluşturulurken hata oluştu: ' . $e->getMessage());
        }
    }
}
