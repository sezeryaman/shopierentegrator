<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ClearBarcodeCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'barcode:clear-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Barkod cache dosyalarını temizle';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $cachePath = storage_path('app/public/barcodes');
        
        if (File::exists($cachePath)) {
            $files = File::glob($cachePath . '/*.png');
            $count = count($files);
            
            foreach ($files as $file) {
                File::delete($file);
            }
            
            $this->info("{$count} barkod cache dosyası silindi.");
        } else {
            $this->info("Barkod cache klasörü bulunamadı.");
        }
        
        return 0;
    }
} 