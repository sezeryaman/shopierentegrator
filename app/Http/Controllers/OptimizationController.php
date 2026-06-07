<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\OptimizationRun;

class OptimizationController extends Controller
{
    public function showOptimizationDashboard()
    {
        $lastRun = OptimizationRun::orderByDesc('started_at')->first();
        $cronEnabled = Cache::get('optimization_cron_enabled', true);

        return view('optimization.dashboard', compact('lastRun', 'cronEnabled'));
    }

    public function runOptimizationManually(Request $request)
    {
        try {
            $currentProgress = Cache::get('optimization_progress');
            if ($currentProgress && ($currentProgress['status'] ?? '') === 'running') {
                return response()->json([
                    'success' => false,
                    'message' => 'Optimizasyon zaten devam ediyor.'
                ], 409);
            }

            Cache::forget('optimization_progress');

            $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
            if ($isWindows) {
                $command = 'start /B php "' . base_path('artisan') . '" shopier:optimize --trigger=manual --force';
                pclose(popen($command, 'r'));
            } else {
                $command = 'php ' . base_path('artisan') . ' shopier:optimize --trigger=manual --force > /dev/null 2>&1 &';
                exec($command);
            }

            return response()->json([
                'success' => true,
                'message' => 'Optimizasyon baslatildi. Ilerlemeyi takip edebilirsiniz.'
            ]);

        } catch (\Exception $e) {
            Log::error('Manuel optimizasyon baslatma hatasi', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Baslatma hatasi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getOptimizationProgress(Request $request)
    {
        $progress = Cache::get('optimization_progress');

        if (!$progress) {
            return response()->json([
                'success' => false,
                'message' => 'Aktif optimizasyon islemi yok.'
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $progress
        ]);
    }

    public function getOptimizationHistory(Request $request)
    {
        $runs = OptimizationRun::orderByDesc('started_at')
            ->limit(20)
            ->get()
            ->map(function ($run) {
                $run->duration = $run->duration;
                return $run;
            });

        return response()->json([
            'success' => true,
            'data' => $runs
        ]);
    }

    public function toggleOptimizationCron(Request $request)
    {
        $current = Cache::get('optimization_cron_enabled', true);
        $newValue = !$current;
        Cache::put('optimization_cron_enabled', $newValue, 60 * 24 * 365);

        return response()->json([
            'success' => true,
            'enabled' => $newValue,
            'message' => $newValue ? 'Otomatik optimizasyon aktif edildi.' : 'Otomatik optimizasyon devre disi birakildi.'
        ]);
    }
}
