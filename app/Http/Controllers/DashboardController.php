<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Barcode;
use App\Models\Refund;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    private const CACHE_TTL = 3600; // 1 saat

    public function index()
    {
        $data = Cache::remember('dashboard_data', self::CACHE_TTL, function () {
            return $this->buildDashboardData();
        });

        $data['generatedAt'] = Cache::get('dashboard_generated_at');

        // Route'ları ekle (cache'lenemez)
        $data['recentOrders'] = collect($data['recentOrders'])->map(function ($order) {
            $orderId = $order['order_id'] ?? null;
            $order['route'] = $orderId ? route('orders.show', $orderId) : null;
            return $order;
        });

        return view('dashboard', $data);
    }

    public function refresh()
    {
        Cache::forget('dashboard_data');
        Cache::forget('dashboard_generated_at');

        return redirect()->route('dashboard')->with('status', 'Rapor verileri yenilendi.');
    }

    private function buildDashboardData(): array
    {
        $now = Carbon::now();

        // --- Toplam veriler ---
        $totalOrders = Order::count();
        $totalProducts = Barcode::where('product_type', 'product')->count();

        // --- İade verileri ---
        $succeededRefunds = Refund::where('status', 'succeeded')->get();
        $totalRefunds = (float) $succeededRefunds->sum('total');

        $totalRevenue = (float) Order::where('status', 'fulfilled')->sum('total') - $totalRefunds;

        $refundMonthlyData = $succeededRefunds
            ->filter(fn($r) => $r->date_refunded || $r->date_created)
            ->groupBy(fn($r) => ($r->date_refunded ?? $r->date_created)->format('Y-m'))
            ->map(fn($group) => [
                'count' => $group->count(),
                'total' => round($group->sum('total'), 2),
            ]);

        $refundByPlatform = $succeededRefunds->groupBy('order_type')->map(fn($g) => [
            'count' => $g->count(),
            'total' => round($g->sum('total'), 2),
        ]);

        // --- Aylık veriler ---
        $monthlyData = Order::where('created_at', '>=', $now->copy()->subMonths(6)->startOfMonth())
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total) as revenue')
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $months = collect();
        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->subMonths($i)->format('Y-m');
            $found = $monthlyData->get($m);
            $refundFound = $refundMonthlyData->get($m);

            $grossRevenue = $found ? round($found->revenue, 2) : 0;
            $refundAmount = $refundFound ? $refundFound['total'] : 0;

            $months->push([
                'month' => $now->copy()->subMonths($i)->translatedFormat('M Y'),
                'order_count' => $found ? $found->order_count : 0,
                'revenue' => round($grossRevenue - $refundAmount, 2),
                'refund' => $refundAmount,
            ]);
        }

        // --- Sipariş durumları ---
        $statusCounts = Order::select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // --- Ödeme yöntemleri ---
        $cashTotal = (float) Order::sum('crash');
        $creditCardTotal = (float) Order::sum('credit_card');
        $bankTransferTotal = (float) Order::sum('bank_transfer');

        $mergedPayments = [];
        if ($cashTotal > 0) $mergedPayments['Nakit'] = $cashTotal;
        if ($creditCardTotal > 0) $mergedPayments['Kredi Kartı'] = $creditCardTotal;
        if ($bankTransferTotal > 0) $mergedPayments['Havale/EFT'] = $bankTransferTotal;

        $paymentGrossTotal = array_sum($mergedPayments);
        if ($paymentGrossTotal > 0 && $totalRefunds > 0) {
            foreach ($mergedPayments as $label => $amount) {
                $ratio = $amount / $paymentGrossTotal;
                $mergedPayments[$label] = round($amount - ($totalRefunds * $ratio), 2);
            }
        }
        $mergedPayments = array_filter($mergedPayments, fn($v) => $v > 0);

        // --- Platform dağılımı ---
        $platformRevenue = Order::select('order_type', DB::raw('SUM(total) as revenue'))
            ->groupBy('order_type')
            ->pluck('revenue', 'order_type')
            ->toArray();

        $platformCounts = [];
        foreach ($platformRevenue as $type => $revenue) {
            $refund = (float) ($refundByPlatform->get($type)['total'] ?? 0);
            $net = round((float) $revenue - $refund, 2);
            if ($net > 0) {
                $platformCounts[$type] = $net;
            }
        }

        // --- Son siparişler ---
        $recentOrders = Order::orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'customer_name' => trim($order->customer_first_name . ' ' . $order->customer_last_name),
                    'status' => $order->status,
                    'is_paid' => $order->is_paid,
                    'total' => $order->total,
                    'date' => $order->created_at?->toIso8601String(),
                    'source' => $order->order_type,
                    'order_id' => $order->id,
                ];
            })
            ->toArray();

        // --- Bugünkü veriler ---
        $todayStr = $now->toDateString();
        $todayOrders = Order::whereDate('created_at', $todayStr)->count();
        $todayRevenue = (float) Order::where('status', 'fulfilled')
            ->whereDate('created_at', $todayStr)
            ->sum('total');

        $todayRefunds = (float) $succeededRefunds
            ->filter(fn($r) => ($r->date_refunded ?? $r->date_created)?->toDateString() === $todayStr)
            ->sum('total');

        $todayRevenue -= $todayRefunds;

        // Cache zamanını kaydet
        Cache::put('dashboard_generated_at', $now->toDateTimeString(), self::CACHE_TTL);

        return compact(
            'totalOrders',
            'totalRevenue',
            'totalProducts',
            'totalRefunds',
            'months',
            'statusCounts',
            'mergedPayments',
            'platformCounts',
            'recentOrders',
            'todayOrders',
            'todayRevenue'
        );
    }
}
