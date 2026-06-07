<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearShopierCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shopier:clear-cache {type? : Cache türü (orders, categories, shippings, all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Shopier API cache\'ini temizler';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->argument('type') ?? 'all';
        
        $this->info('Shopier cache temizleniyor...');
        
        if ($type === 'all' || $type === 'orders') {
            $this->clearCacheByPattern('shopier_orders_*');
            $this->info('✓ Siparişler cache\'i temizlendi');
        }
        
        if ($type === 'all' || $type === 'categories') {
            $this->clearCacheByPattern('shopier_categories_*');
            $this->info('✓ Kategoriler cache\'i temizlendi');
        }
        
        if ($type === 'all' || $type === 'shippings') {
            $this->clearCacheByPattern('shopier_shippings_*');
            $this->info('✓ Kargo cache\'i temizlendi');
        }
        
        $this->info('Cache temizleme işlemi tamamlandı!');
    }
    
    /**
     * Belirli pattern'e uyan cache'leri temizler
     */
    private function clearCacheByPattern($pattern)
    {
        // Cache driver'ı kontrol et
        $driver = config('cache.default');
        
        if ($driver === 'redis') {
            // Redis için pattern ile temizleme
            $redis = Cache::getRedis();
            $keys = $redis->keys($pattern);
            foreach ($keys as $key) {
                $redis->del($key);
            }
        } else {
            // File cache için manuel temizleme
            $this->warn('Redis kullanılmıyor. Manuel cache temizleme gerekebilir.');
        }
    }
} 