<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Http\Controllers\BarcodeController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GenerateBarcodeImages implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $barcodes;
    protected $jobId;

    public function __construct($barcodes, $jobId)
    {
        $this->barcodes = $barcodes;
        $this->jobId = $jobId;
    }

    public function handle()
    {
        $barcodeController = app(BarcodeController::class);
        $total = count($this->barcodes);
        $processed = 0;

        // Progress başlangıcı
        Cache::put("barcode_generation_progress_{$this->jobId}", [
            'status' => 'processing',
            'total' => $total,
            'processed' => 0,
            'percentage' => 0,
            'message' => 'Barkod görselleri oluşturuluyor...'
        ], 300); // 5 dakika cache

        foreach ($this->barcodes as $barcode) {
            try {
                // Barkod görselini oluştur
                $barcodeController->generateBarcodeImage($barcode);
                $processed++;
                
                // Progress güncelle
                $percentage = round(($processed / $total) * 100);
                Cache::put("barcode_generation_progress_{$this->jobId}", [
                    'status' => 'processing',
                    'total' => $total,
                    'processed' => $processed,
                    'percentage' => $percentage,
                    'message' => "Barkod görselleri oluşturuluyor... ({$processed}/{$total})"
                ], 300);

                // Kısa bir bekleme (rate limiting)
                usleep(100000); // 0.1 saniye

            } catch (\Exception $e) {
                Log::error("Barkod görseli oluşturma hatası: " . $e->getMessage(), [
                    'barcode' => $barcode,
                    'job_id' => $this->jobId
                ]);
            }
        }

        // Tamamlandı
        Cache::put("barcode_generation_progress_{$this->jobId}", [
            'status' => 'completed',
            'total' => $total,
            'processed' => $processed,
            'percentage' => 100,
            'message' => 'Barkod görselleri hazır!'
        ], 300);
    }
} 