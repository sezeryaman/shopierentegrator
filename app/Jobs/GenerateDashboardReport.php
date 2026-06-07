<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Barcode;
use App\Models\Refund;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class GenerateDashboardReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 120;
    public $tries = 2;

    public function __construct()
    {
        $this->onQueue('default');
    }

    public function handle(): void
    {
        $now = Carbon::now();

        try {
            Cache::put('dashboard_status', 'generating', 600);

            // --- Toplam veriler ---
            $totalOrders = Order::count();
            $totalRevenue = (float) Order::where('status', 'fulfilled')->sum('total');
            $totalProducts = Barcode::where('product_type', 'product')->count();

            // --- İade verileri ---
            $succeededRefunds = Refund::where('status', 'succeeded')->get();
            $totalRefunds = (float) $succeededRefunds->sum('total');

            $totalRevenue -= $totalRefunds;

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

            // İade toplamını orantısal düş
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

            $data = compact(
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

            Cache::put('dashboard_data', $data, 3600);
            Cache::put('dashboard_generated_at', $now->toDateTimeString(), 3600);
            Cache::put('dashboard_status', 'ready', 3600);

            Log::info('Dashboard raporu başarıyla oluşturuldu.');

        } catch (\Throwable $e) {
            Log::error('Dashboard rapor oluşturma hatası: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            Cache::put('dashboard_status', 'error', 600);
        }
    }
}
