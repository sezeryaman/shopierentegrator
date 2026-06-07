<?php

namespace App\Http\Controllers;

use App\Models\InternetOrderShipping;
use App\Services\ShopierService;
use Illuminate\Http\Request;
use App\Models\ShippingCompany;

class ShippingController extends Controller
{
    protected $shopierService;

    public function __construct(ShopierService $shopierService)
    {
        $this->shopierService = $shopierService;
    }

    public function index(Request $request)
    {
        // Shopier kargoları
        $shopierShippings = $this->shopierService->getShippings();
        foreach ($shopierShippings as &$shipping) {
            $shipping['source'] = 'shopier';
        }

        // Internet siparişi kargoları
        $internetShippings = InternetOrderShipping::all()->toArray();
        foreach ($internetShippings as &$shipping) {
            $shipping['source'] = 'internet';
        }

        // Birleştir
        $allShippings = array_merge($shopierShippings, $internetShippings);

        // Tarihe göre sırala (isteğe bağlı)
        usort($allShippings, function($a, $b) {
            $dateA = $a['date_created'] ?? $a['created_at'] ?? null;
            $dateB = $b['date_created'] ?? $b['created_at'] ?? null;
            return strtotime($dateB) <=> strtotime($dateA);
        });

        return view('shippings.index', compact('allShippings'));
    }

    public function create()
    {
        $order_id = request('order_id');

        if ($order_id) {
            // Yerel sipariş ise tipini kontrol et
            if (is_numeric($order_id)) {
                $order = \App\Models\Order::find($order_id);
                if ($order && $order->order_type === 'store') {
                    return redirect()->route('orders.show', $order->id)
                        ->with('error', 'Mağaza tipindeki siparişlere kargo kaydı eklenemez.');
                }
            }
            
            // Siparişe ait kargo kaydı var mı kontrol et
            $existingShipping = InternetOrderShipping::where('order_id', $order_id)->first();
            if ($existingShipping) {
                return redirect()->route('shippings.show', $existingShipping->id)
                    ->with('info', 'Bu sipariş için zaten bir kargo kaydı mevcut. Mevcut kaydı görüntülüyorsunuz.');
            }
        }

        $companies = ShippingCompany::orderBy('name')->get();
        return view('shippings.create', compact('companies', 'order_id'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => 'required|string',
            'status' => 'required|in:shipped,notShipped',
            'method' => 'required|in:standard,contracted',
            'type' => 'required|in:firstShipment,secondShipment,returnShipment',
            'date_dispatched' => 'nullable|date',
            'company' => 'nullable|string',
            'code' => 'nullable|string',
            'tracking_number' => 'nullable|string',
            'tracking_url' => 'nullable|string',
            'size' => 'nullable|string',
            'size_unit' => 'nullable|string',
            'weight' => 'nullable|string',
            'weight_unit' => 'nullable|string',
            'cost' => 'nullable|string',
            'currency' => 'nullable|string',
        ]);

        // Otomatik tarih ekle
        $validated['date_created'] = now();

        // Yerel sipariş ise tipini kontrol et
        if (is_numeric($validated['order_id'])) {
            $order = \App\Models\Order::find($validated['order_id']);
            if ($order && $order->order_type === 'store') {
                return redirect()->route('orders.show', $order->id)
                    ->with('error', 'Mağaza tipindeki siparişlere kargo kaydı eklenemez.');
            }
        }

        // Siparişe ait kargo kaydı var mı tekrar kontrol et
        $existingShipping = InternetOrderShipping::where('order_id', $validated['order_id'])->first();
        if ($existingShipping) {
            return redirect()->route('shippings.show', $existingShipping->id)
                ->with('error', 'Bu sipariş için zaten bir kargo kaydı oluşturulmuş.');
        }

        // Veritabanına kaydet
        InternetOrderShipping::create($validated);

        // Eğer Shopier siparişi ise API'yi de güncelle
        if (str_starts_with($validated['order_id'], 'SH-')) {
            try {
                $shopierOrderId = str_replace('SH-', '', $validated['order_id']);
                
                // Shopier API'ye kargo bilgilerini gönder
                $shippingData = [
                    'company' => $validated['company'],
                    'tracking_number' => $validated['tracking_number'],
                    'tracking_url' => $validated['tracking_url'],
                    'method' => $validated['method'],
                    'type' => $validated['type']
                ];
                
                $result = $this->shopierService->addShippingToOrder($shopierOrderId, $shippingData);
                
                if ($result) {
                    \Log::info('Shopier siparişine kargo bilgisi eklendi', [
                        'order_id' => $shopierOrderId,
                        'shipping_data' => $shippingData
                    ]);
                    
                    // Eğer sipariş zaten shipped durumundaysa kullanıcıya bilgi ver
                    $order = $this->shopierService->getOrder($shopierOrderId);
                    if ($order) {
                        $fulfillments = $order['fulfillments'] ?? [];
                        $hasShipped = false;
                        foreach ($fulfillments as $fulfillment) {
                            if (($fulfillment['status'] ?? '') === 'shipped') {
                                $hasShipped = true;
                                break;
                            }
                        }
                        
                        if ($hasShipped) {
                            return redirect()->route('shippings.index')
                                ->with('success', 'Kargo kaydı eklendi.')
                                ->with('info', 'Shopier siparişi zaten kargolandığı için API güncellemesi yapılmadı.');
                        } else {
                            return redirect()->route('shippings.index')
                                ->with('success', 'Kargo kaydı eklendi ve Shopier siparişi kargolandı olarak işaretlendi.');
                        }
                    }
                } else {
                    \Log::warning('Shopier API güncellemesi başarısız', [
                        'order_id' => $shopierOrderId
                    ]);
                }
            } catch (\Exception $e) {
                \Log::error('Shopier kargo ekleme hatası', [
                    'order_id' => $validated['order_id'],
                    'error' => $e->getMessage()
                ]);
                
                // Kullanıcıya uyarı ver ama işlemi durdurma
                return redirect()->route('shippings.index')
                    ->with('success', 'Kargo kaydı eklendi ancak Shopier API güncellemesi başarısız oldu.')
                    ->with('warning', 'Shopier API Hatası: ' . $e->getMessage());
            }
        }

        return redirect()->route('shippings.index')->with('success', 'Kargo kaydı eklendi.');
    }

    public function show($id)
    {
        $shipping = InternetOrderShipping::findOrFail($id);
        return view('shippings.show', compact('shipping'));
    }

    public function edit($id)
    {
        $shipping = InternetOrderShipping::findOrFail($id);
        $companies = ShippingCompany::orderBy('name')->get();
        return view('shippings.edit', compact('shipping', 'companies'));
    }

    public function update(Request $request, $id)
    {
        $shipping = InternetOrderShipping::findOrFail($id);
        $validated = $request->validate([
            'order_id' => 'required|string',
            'status' => 'required|in:shipped,notShipped',
            'method' => 'required|in:standard,contracted',
            'type' => 'required|in:firstShipment,secondShipment,returnShipment',
            'date_created' => 'nullable|date',
            'date_dispatched' => 'nullable|date',
            'company' => 'nullable|string',
            'code' => 'nullable|string',
            'tracking_number' => 'nullable|string',
            'tracking_url' => 'nullable|string',
            'size' => 'nullable|string',
            'size_unit' => 'nullable|string',
            'weight' => 'nullable|string',
            'weight_unit' => 'nullable|string',
            'cost' => 'nullable|string',
            'currency' => 'nullable|string',
        ]);
        
        // Veritabanını güncelle
        $shipping->update($validated);

        // Eğer Shopier siparişi ise API'yi de güncelle
        if (str_starts_with($validated['order_id'], 'SH-')) {
            try {
                $shopierOrderId = str_replace('SH-', '', $validated['order_id']);
                
                // Shopier API'ye kargo bilgilerini gönder
                $shippingData = [
                    'company' => $validated['company'],
                    'tracking_number' => $validated['tracking_number'],
                    'tracking_url' => $validated['tracking_url'],
                    'method' => $validated['method'],
                    'type' => $validated['type']
                ];
                
                $result = $this->shopierService->addShippingToOrder($shopierOrderId, $shippingData);
                
                if ($result) {
                    \Log::info('Shopier siparişine kargo bilgisi güncellendi', [
                        'order_id' => $shopierOrderId,
                        'shipping_data' => $shippingData
                    ]);
                    
                    // Eğer sipariş zaten shipped durumundaysa kullanıcıya bilgi ver
                    $order = $this->shopierService->getOrder($shopierOrderId);
                    if ($order) {
                        $fulfillments = $order['fulfillments'] ?? [];
                        $hasShipped = false;
                        foreach ($fulfillments as $fulfillment) {
                            if (($fulfillment['status'] ?? '') === 'shipped') {
                                $hasShipped = true;
                                break;
                            }
                        }
                        
                        if ($hasShipped) {
                            return redirect()->route('shippings.index')
                                ->with('success', 'Kargo kaydı güncellendi.')
                                ->with('info', 'Shopier siparişi zaten kargolandığı için API güncellemesi yapılmadı.');
                        } else {
                            return redirect()->route('shippings.index')
                                ->with('success', 'Kargo kaydı güncellendi ve Shopier siparişi kargolandı olarak işaretlendi.');
                        }
                    }
                } else {
                    \Log::warning('Shopier API güncellemesi başarısız', [
                        'order_id' => $shopierOrderId
                    ]);
                }
            } catch (\Exception $e) {
                \Log::error('Shopier kargo güncelleme hatası', [
                    'order_id' => $validated['order_id'],
                    'error' => $e->getMessage()
                ]);
                
                // Kullanıcıya uyarı ver ama işlemi durdurma
                return redirect()->route('shippings.index')
                    ->with('success', 'Kargo kaydı güncellendi ancak Shopier API güncellemesi başarısız oldu.')
                    ->with('warning', 'Shopier API Hatası: ' . $e->getMessage());
            }
        }

        return redirect()->route('shippings.index')->with('success', 'Kargo kaydı güncellendi.');
    }

    public function destroy($id)
    {
        $shipping = InternetOrderShipping::findOrFail($id);
        $shipping->delete();
        return redirect()->route('shippings.index')->with('success', 'Kargo kaydı silindi.');
    }
} 