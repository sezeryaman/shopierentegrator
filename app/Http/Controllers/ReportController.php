<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Refund;
use App\Models\Barcode;
use App\Services\ShopierService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    protected $shopierService;

    public function __construct(ShopierService $shopierService)
    {
        $this->shopierService = $shopierService;
    }

    public function index()
    {
        return view('reports.index');
    }

    public function generateReport(Request $request)
    {
        $reportType = $request->report_type;

        // Toplam Mal Raporu için tarih ve zaman aralığı gerekmez
        if ($reportType === 'total_stock') {
            return $this->generateTotalStockReport();
        }

        // Diğer raporlar için tarih ve zaman aralığı gerekli
        $request->validate([
            'report_type' => 'required|in:total_orders,profit_calculation,total_stock',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'time_interval' => 'required|in:daily,weekly,monthly',
        ]);

        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;
        $timeInterval = $request->time_interval;

        if ($reportType === 'total_orders') {
            return $this->generateTotalOrdersReport($dateFrom, $dateTo, $timeInterval);
        } elseif ($reportType === 'profit_calculation') {
            return $this->generateProfitReport($dateFrom, $dateTo, $timeInterval);
        }

        return redirect()->route('reports.index')->with('error', 'Geçersiz rapor türü.');
    }

    private function generateTotalOrdersReport($dateFrom, $dateTo, $timeInterval)
    {
        $localRevenue = 0;
        $shopierRevenue = 0;
        $localRefunds = 0;
        $shopierRefunds = 0;

        // 1. Yerel siparişlerden gelir hesapla (tamamlanan siparişler)
        $localOrders = Order::where('status', 'fulfilled')
            ->whereBetween('created_at', [
                $dateFrom . ' 00:00:00',
                $dateTo . ' 23:59:59'
            ])
            ->get();

        foreach ($localOrders as $order) {
            $localRevenue += $order->total;
        }

        // 2. Shopier siparişlerinden gelir hesapla (tamamlanan siparişler)
        try {
            $shopierOrders = $this->shopierService->getAllOrders($dateFrom, $dateTo);

            foreach ($shopierOrders as $order) {
                // Sadece tamamlanan siparişleri hesapla
                if (($order['status'] ?? 'unfulfilled') === 'fulfilled') {
                    $shopierRevenue += $order['totals']['total'] ?? 0;
                }
            }
        } catch (\Exception $e) {
            \Log::error('Shopier API hatası: ' . $e->getMessage());
        }

        // 3. İade tutarlarını hesapla
        $refunds = Refund::where('status', 'succeeded')
            ->whereBetween('date_created', [
                $dateFrom . ' 00:00:00',
                $dateTo . ' 23:59:59'
            ])
            ->get();

        foreach ($refunds as $refund) {
            if ($refund->order_type === 'local') {
                $localRefunds += $refund->total;
            } elseif ($refund->order_type === 'shopier') {
                $shopierRefunds += $refund->total;
            }
        }

        // Net gelirleri hesapla (gelir - iade)
        $netLocalRevenue = $localRevenue - $localRefunds;
        $netShopierRevenue = $shopierRevenue - $shopierRefunds;
        $totalRevenue = $netLocalRevenue + $netShopierRevenue;

        // Detaylı zaman bazlı rapor verisi
        $detailedData = $this->getDetailedTimeBasedData($dateFrom, $dateTo, $timeInterval, 'orders');

        $reportData = [
            'report_type' => 'Toplam Sipariş Raporu',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'time_interval' => $timeInterval,
            'total_revenue' => $totalRevenue,
            'local_revenue' => $localRevenue,
            'shopier_revenue' => $shopierRevenue,
            'local_refunds' => $localRefunds,
            'shopier_refunds' => $shopierRefunds,
            'net_local_revenue' => $netLocalRevenue,
            'net_shopier_revenue' => $netShopierRevenue,
            'local_orders_count' => $localOrders->count(),
            'shopier_orders_count' => count(array_filter($shopierOrders ?? [], function($order) {
                return ($order['status'] ?? 'unfulfilled') === 'fulfilled';
            })),
            'total_orders_count' => $localOrders->count() + count(array_filter($shopierOrders ?? [], function($order) {
                return ($order['status'] ?? 'unfulfilled') === 'fulfilled';
            })),
            'refunds_count' => $refunds->count(),
            'detailed_data' => $detailedData
        ];

        return view('reports.total-orders', compact('reportData'));
    }

    private function generateProfitReport($dateFrom, $dateTo, $timeInterval)
    {
        $localRevenue = 0;
        $shopierRevenue = 0;
        $localRefunds = 0;
        $shopierRefunds = 0;
        $totalCost = 0;

        // 1. Yerel siparişlerden gelir ve maliyet hesapla
        $localOrders = Order::where('status', 'fulfilled')
            ->whereBetween('created_at', [
                $dateFrom . ' 00:00:00',
                $dateTo . ' 23:59:59'
            ])
            ->with('lineItems')
            ->get();

        // Barcode ilişkilerini ayrı ayrı yükle
        foreach ($localOrders as $order) {
            $order->load(['lineItems.barcode']);
        }

        \Log::info('Orders loaded', [
            'count' => $localOrders->count(),
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);

        foreach ($localOrders as $order) {
            $localRevenue += $order->total;

            foreach ($order->lineItems as $lineItem) {
                // barcode ilişkisini kontrol et - string değil obje olmalı
                // Eğer ilişki yüklenmemişse veya string ise, ilişkiyi yükle
                if (!$lineItem->relationLoaded('barcode') || !is_object($lineItem->barcode)) {
                    $lineItem->load('barcode');
                }
                
                // Artık obje olmalı, kontrol et
                if ($lineItem->barcode && is_object($lineItem->barcode) && isset($lineItem->barcode->cost_price) && $lineItem->barcode->cost_price) {
                    $totalCost += $lineItem->barcode->cost_price * $lineItem->quantity;
                }
            }
        }

        // 2. Shopier siparişlerinden gelir hesapla
        try {
            $shopierOrders = $this->shopierService->getAllOrders($dateFrom, $dateTo);

            foreach ($shopierOrders as $order) {
                if (($order['status'] ?? 'unfulfilled') === 'fulfilled') {
                    $shopierRevenue += $order['totals']['total'] ?? 0;

                    // Shopier siparişlerinin maliyetini hesapla (varsayılan maliyet fiyatı)
                    if (isset($order['line_items'])) {
                        foreach ($order['line_items'] as $item) {
                            // Shopier'den gelen ürünlerin maliyet fiyatını varsayılan olarak %60 al
                            $itemCost = ($item['totals']['total'] ?? 0) * 0.6;
                            $totalCost += $itemCost;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::error('Shopier API hatası: ' . $e->getMessage());
        }

        // 3. İade tutarlarını hesapla
        $refunds = Refund::where('status', 'succeeded')
            ->whereBetween('date_created', [
                $dateFrom . ' 00:00:00',
                $dateTo . ' 23:59:59'
            ])
            ->get();

        foreach ($refunds as $refund) {
            if ($refund->order_type === 'local') {
                $localRefunds += $refund->total;
            } elseif ($refund->order_type === 'shopier') {
                $shopierRefunds += $refund->total;
            }
        }

        // Net gelirleri hesapla (gelir - iade)
        $netLocalRevenue = $localRevenue - $localRefunds;
        $netShopierRevenue = $shopierRevenue - $shopierRefunds;
        $totalRevenue = $netLocalRevenue + $netShopierRevenue;
        $netProfit = $totalRevenue - $totalCost;

        \Log::info('Profit calculation summary', [
            'total_revenue' => $totalRevenue,
            'total_cost' => $totalCost,
            'net_profit' => $netProfit,
            'local_orders_count' => $localOrders->count(),
            'shopier_orders_count' => count(array_filter($shopierOrders ?? [], function($order) {
                return ($order['status'] ?? 'unfulfilled') === 'fulfilled';
            }))
        ]);

        // Detaylı zaman bazlı rapor verisi
        $detailedData = $this->getDetailedTimeBasedData($dateFrom, $dateTo, $timeInterval, 'profit');

        $reportData = [
            'report_type' => 'Kar Hesaplama',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'time_interval' => $timeInterval,
            'total_revenue' => $totalRevenue,
            'local_revenue' => $localRevenue,
            'shopier_revenue' => $shopierRevenue,
            'local_refunds' => $localRefunds,
            'shopier_refunds' => $shopierRefunds,
            'net_local_revenue' => $netLocalRevenue,
            'net_shopier_revenue' => $netShopierRevenue,
            'total_cost' => $totalCost,
            'net_profit' => $netProfit,
            'profit_margin' => $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0,
            'local_orders_count' => $localOrders->count(),
            'shopier_orders_count' => count(array_filter($shopierOrders ?? [], function($order) {
                return ($order['status'] ?? 'unfulfilled') === 'fulfilled';
            })),
            'total_orders_count' => $localOrders->count() + count(array_filter($shopierOrders ?? [], function($order) {
                return ($order['status'] ?? 'unfulfilled') === 'fulfilled';
            })),
            'refunds_count' => $refunds->count(),
            'detailed_data' => $detailedData
        ];

        return view('reports.profit', compact('reportData'));
    }

    private function getDetailedTimeBasedData($dateFrom, $dateTo, $timeInterval, $reportType)
    {
        $startDate = Carbon::parse($dateFrom);
        $endDate = Carbon::parse($dateTo);
        $detailedData = [];

        if ($timeInterval === 'daily') {
            $currentDate = $startDate->copy();

            while ($currentDate <= $endDate) {
                $dateKey = $currentDate->format('Y-m-d');
                $nextDate = $currentDate->copy()->addDay();

                $dailyData = $this->getDailyData($currentDate, $nextDate, $reportType);
                $detailedData[$dateKey] = $dailyData;

                $currentDate = $nextDate;
            }
        } elseif ($timeInterval === 'weekly') {
            $currentDate = $startDate->copy()->startOfWeek();

            while ($currentDate <= $endDate) {
                $weekKey = $currentDate->format('Y-W');
                $weekEnd = $currentDate->copy()->endOfWeek();

                $weeklyData = $this->getWeeklyData($currentDate, $weekEnd, $reportType);
                $detailedData[$weekKey] = $weeklyData;

                $currentDate = $currentDate->copy()->addWeek();
            }
        } elseif ($timeInterval === 'monthly') {
            $currentDate = $startDate->copy()->startOfMonth();

            while ($currentDate <= $endDate) {
                $monthKey = $currentDate->format('Y-m');
                $monthEnd = $currentDate->copy()->endOfMonth();

                $monthlyData = $this->getMonthlyData($currentDate, $monthEnd, $reportType);
                $detailedData[$monthKey] = $monthlyData;

                $currentDate = $currentDate->copy()->addMonth();
            }
        }

        return $detailedData;
    }

    private function getDailyData($startDate, $endDate, $reportType)
    {
        $localOrders = Order::where('status', 'fulfilled')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $localRevenue = $localOrders->sum('total');
        $localOrdersCount = $localOrders->count();

        // Shopier siparişleri
        $shopierRevenue = 0;
        $shopierOrdersCount = 0;

        try {
            $shopierOrders = $this->shopierService->getAllOrders(
                $startDate->format('Y-m-d'),
                $startDate->format('Y-m-d')
            );

            foreach ($shopierOrders as $order) {
                if (($order['status'] ?? 'unfulfilled') === 'fulfilled') {
                    $shopierRevenue += $order['totals']['total'] ?? 0;
                    $shopierOrdersCount++;
                }
            }
        } catch (\Exception $e) {
            \Log::error('Shopier API hatası: ' . $e->getMessage());
        }

        $totalRevenue = $localRevenue + $shopierRevenue;
        $totalOrdersCount = $localOrdersCount + $shopierOrdersCount;

        $data = [
            'date' => $startDate->format('Y-m-d'),
            'local_orders_count' => $localOrdersCount,
            'shopier_orders_count' => $shopierOrdersCount,
            'total_orders_count' => $totalOrdersCount,
            'local_revenue' => $localRevenue,
            'shopier_revenue' => $shopierRevenue,
            'total_revenue' => $totalRevenue,
        ];

        if ($reportType === 'profit') {
            $totalCost = 0;

            foreach ($localOrders as $order) {
                $order->load(['lineItems.barcode']);
                foreach ($order->lineItems as $lineItem) {
                    // barcode ilişkisini kontrol et - string değil obje olmalı
                    // Eğer ilişki yüklenmemişse veya string ise, ilişkiyi yükle
                    if (!$lineItem->relationLoaded('barcode') || !is_object($lineItem->barcode)) {
                        $lineItem->load('barcode');
                    }
                    
                    // Artık obje olmalı, kontrol et
                    if ($lineItem->barcode && is_object($lineItem->barcode) && isset($lineItem->barcode->cost_price) && $lineItem->barcode->cost_price) {
                        $totalCost += $lineItem->barcode->cost_price * $lineItem->quantity;
                    }
                }
            }

            $data['total_cost'] = $totalCost;
            $data['net_profit'] = $totalRevenue - $totalCost;
            $data['profit_margin'] = $totalRevenue > 0 ? (($totalRevenue - $totalCost) / $totalRevenue) * 100 : 0;
        }

        return $data;
    }

    private function getWeeklyData($startDate, $endDate, $reportType)
    {
        $localOrders = Order::where('status', 'fulfilled')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $localRevenue = $localOrders->sum('total');
        $localOrdersCount = $localOrders->count();

        // Shopier siparişleri
        $shopierRevenue = 0;
        $shopierOrdersCount = 0;

        try {
            $shopierOrders = $this->shopierService->getAllOrders(
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            );

            foreach ($shopierOrders as $order) {
                if (($order['status'] ?? 'unfulfilled') === 'fulfilled') {
                    $shopierRevenue += $order['totals']['total'] ?? 0;
                    $shopierOrdersCount++;
                }
            }
        } catch (\Exception $e) {
            \Log::error('Shopier API hatası: ' . $e->getMessage());
        }

        $totalRevenue = $localRevenue + $shopierRevenue;
        $totalOrdersCount = $localOrdersCount + $shopierOrdersCount;

        $data = [
            'week_start' => $startDate->format('Y-m-d'),
            'week_end' => $endDate->format('Y-m-d'),
            'local_orders_count' => $localOrdersCount,
            'shopier_orders_count' => $shopierOrdersCount,
            'total_orders_count' => $totalOrdersCount,
            'local_revenue' => $localRevenue,
            'shopier_revenue' => $shopierRevenue,
            'total_revenue' => $totalRevenue,
        ];

        if ($reportType === 'profit') {
            $totalCost = 0;

            foreach ($localOrders as $order) {
                $order->load(['lineItems.barcode']);
                foreach ($order->lineItems as $lineItem) {
                    // barcode ilişkisini kontrol et - string değil obje olmalı
                    // Eğer ilişki yüklenmemişse veya string ise, ilişkiyi yükle
                    if (!$lineItem->relationLoaded('barcode') || !is_object($lineItem->barcode)) {
                        $lineItem->load('barcode');
                    }
                    
                    // Artık obje olmalı, kontrol et
                    if ($lineItem->barcode && is_object($lineItem->barcode) && isset($lineItem->barcode->cost_price) && $lineItem->barcode->cost_price) {
                        $totalCost += $lineItem->barcode->cost_price * $lineItem->quantity;
                    }
                }
            }

            $data['total_cost'] = $totalCost;
            $data['net_profit'] = $totalRevenue - $totalCost;
            $data['profit_margin'] = $totalRevenue > 0 ? (($totalRevenue - $totalCost) / $totalRevenue) * 100 : 0;
        }

        return $data;
    }

    private function getMonthlyData($startDate, $endDate, $reportType)
    {
        $localOrders = Order::where('status', 'fulfilled')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get();

        $localRevenue = $localOrders->sum('total');
        $localOrdersCount = $localOrders->count();

        // Shopier siparişleri
        $shopierRevenue = 0;
        $shopierOrdersCount = 0;

        try {
            $shopierOrders = $this->shopierService->getAllOrders(
                $startDate->format('Y-m-d'),
                $endDate->format('Y-m-d')
            );

            foreach ($shopierOrders as $order) {
                if (($order['status'] ?? 'unfulfilled') === 'fulfilled') {
                    $shopierRevenue += $order['totals']['total'] ?? 0;
                    $shopierOrdersCount++;
                }
            }
        } catch (\Exception $e) {
            \Log::error('Shopier API hatası: ' . $e->getMessage());
        }

        $totalRevenue = $localRevenue + $shopierRevenue;
        $totalOrdersCount = $localOrdersCount + $shopierOrdersCount;

        $data = [
            'month' => $startDate->format('Y-m'),
            'local_orders_count' => $localOrdersCount,
            'shopier_orders_count' => $shopierOrdersCount,
            'total_orders_count' => $totalOrdersCount,
            'local_revenue' => $localRevenue,
            'shopier_revenue' => $shopierRevenue,
            'total_revenue' => $totalRevenue,
        ];

        if ($reportType === 'profit') {
            $totalCost = 0;

            foreach ($localOrders as $order) {
                $order->load(['lineItems.barcode']);
                foreach ($order->lineItems as $lineItem) {
                    // barcode ilişkisini kontrol et - string değil obje olmalı
                    // Eğer ilişki yüklenmemişse veya string ise, ilişkiyi yükle
                    if (!$lineItem->relationLoaded('barcode') || !is_object($lineItem->barcode)) {
                        $lineItem->load('barcode');
                    }
                    
                    // Artık obje olmalı, kontrol et
                    if ($lineItem->barcode && is_object($lineItem->barcode) && isset($lineItem->barcode->cost_price) && $lineItem->barcode->cost_price) {
                        $totalCost += $lineItem->barcode->cost_price * $lineItem->quantity;
                    }
                }
            }

            $data['total_cost'] = $totalCost;
            $data['net_profit'] = $totalRevenue - $totalCost;
            $data['profit_margin'] = $totalRevenue > 0 ? (($totalRevenue - $totalCost) / $totalRevenue) * 100 : 0;
        }

        return $data;
    }

    private function generateTotalStockReport()
    {
        // İSTENEN: product_type=product olanlar için
        // - Toplam parasal değer: Σ(price * sku)
        // - Toplam adet: Σ(sku)
        // sku metin olabilir; sayıya cast ederek toplanır
        $result = DB::table('barcodes')
            ->where('product_type', 'product')
            ->selectRaw('
                SUM(COALESCE(price, 0) * CAST(COALESCE(sku, 0) AS UNSIGNED)) AS total_value,
                SUM(CAST(COALESCE(sku, 0) AS UNSIGNED)) AS total_quantity
            ')
            ->first();

        $totalValue = (float) ($result->total_value ?? 0);
        $totalQuantity = (int) ($result->total_quantity ?? 0);
        $productsCount = DB::table('barcodes')->where('product_type', 'product')->count();

        $reportData = [
            'report_type' => 'Toplam Mal Raporu',
            'total_quantity' => $totalQuantity,
            'total_value' => $totalValue,
            'products_count' => $productsCount,
            'products' => [],
        ];

        return view('reports.total-stock', compact('reportData'));
    }
}
