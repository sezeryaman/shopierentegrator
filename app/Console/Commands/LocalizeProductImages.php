<?php

namespace App\Console\Commands;

use App\Models\Barcode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class LocalizeProductImages extends Command
{
    protected $signature = 'products:localize-images {--download : Eksik görselleri CDN\'den indir}';
    protected $description = 'CDN URL olan ürün görsellerini lokal dosyalara yönlendirir, opsiyonel olarak eksikleri indirir';

    public function handle(): int
    {
        $this->info('Ürün görselleri yerelleştiriliyor...');

        // 1. Diskteki mevcut dosyaları tara → product_id => local_path map
        $files = Storage::disk('public')->files('products');
        $localMap = [];
        foreach ($files as $file) {
            $basename = pathinfo($file, PATHINFO_FILENAME); // shopier_37156447
            if (str_starts_with($basename, 'shopier_')) {
                $productId = str_replace('shopier_', '', $basename);
                $localMap[$productId] = '/storage/' . $file;
            } elseif (str_starts_with($basename, 'product_')) {
                // Eski format — product_xxx dosyaları (manual upload)
                continue;
            }
        }

        $this->info(sprintf('Diskte %d lokal görsel bulundu.', count($localMap)));

        // 2. CDN URL'si olan barcodeları güncelle (diskte dosyası olanlar)
        $updated = 0;
        $cdnBarcodes = Barcode::where('image_url', 'like', 'http%')->get();
        $this->info(sprintf('%d barcode CDN URL kullanıyor.', $cdnBarcodes->count()));

        $bar = $this->output->createProgressBar($cdnBarcodes->count());
        $bar->start();

        $toDownload = collect();

        foreach ($cdnBarcodes as $barcode) {
            $pid = (string) $barcode->product_id;

            if (isset($localMap[$pid])) {
                // Dosya zaten diskte — DB'yi güncelle
                $barcode->update(['image_url' => $localMap[$pid]]);
                $updated++;
            } else {
                $toDownload->push($barcode);
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info(sprintf('%d barcode lokal görsele yönlendirildi.', $updated));

        // 3. Opsiyonel: Eksik görselleri indir
        if ($this->option('download') && $toDownload->isNotEmpty()) {
            $this->info(sprintf('%d eksik görsel indiriliyor...', $toDownload->count()));
            $bar = $this->output->createProgressBar($toDownload->count());
            $bar->start();

            $downloaded = 0;
            $failed = 0;

            // 20'li batch ile concurrent indir
            foreach ($toDownload->chunk(20) as $chunk) {
                $responses = Http::pool(function ($pool) use ($chunk) {
                    foreach ($chunk as $barcode) {
                        $pool->as((string) $barcode->id)
                            ->timeout(15)
                            ->get($barcode->image_url);
                    }
                });

                foreach ($chunk as $barcode) {
                    try {
                        $response = $responses[(string) $barcode->id] ?? null;
                        if ($response && $response->successful()) {
                            $ext = strtolower(pathinfo(parse_url($barcode->image_url, PHP_URL_PATH), PATHINFO_EXTENSION));
                            if (empty($ext) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                                $ext = 'jpeg';
                            }

                            $filename = 'shopier_' . $barcode->product_id . '.' . $ext;
                            $storagePath = 'products/' . $filename;

                            Storage::disk('public')->put($storagePath, $response->body());
                            $barcode->update(['image_url' => '/storage/' . $storagePath]);
                            $downloaded++;
                        } else {
                            $failed++;
                        }
                    } catch (\Throwable $e) {
                        $failed++;
                    }

                    $bar->advance();
                }
            }

            $bar->finish();
            $this->newLine();
            $this->info(sprintf('%d görsel indirildi, %d başarısız.', $downloaded, $failed));
        } elseif ($toDownload->isNotEmpty()) {
            $this->warn(sprintf(
                '%d barcode hala CDN kullanıyor (lokal dosya yok). İndirmek için --download flag kullanın.',
                $toDownload->count()
            ));
        }

        $this->info('Tamamlandı!');
        return self::SUCCESS;
    }
}
