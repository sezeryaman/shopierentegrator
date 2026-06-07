<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ShopierService;

class CheckShopierStock extends Command
{
    protected $signature = 'shopier:check-stock {productId}';
    protected $description = 'Shopier ürün ve varyant stoklarını ekrana yazdırır';

    public function handle()
    {
        $productId = $this->argument('productId');
        $this->info("Shopier ürün stok kontrolü başlıyor: $productId");

        $service = new ShopierService();
        $product = $service->getProduct($productId);

        if ($product) {
            $this->line('Ürün: ' . ($product['title'] ?? 'Bilinmiyor'));
            $this->line('Toplam Stok: ' . ($product['stockQuantity'] ?? 0));
            $this->line('Stok Durumu: ' . ($product['stockStatus'] ?? 'Bilinmiyor'));
            if (isset($product['variants'])) {
                $this->line("\nVaryantlar:");
                foreach ($product['variants'] as $variant) {
                    $size = $variant['selectionTitle'][0] ?? 'Unknown';
                    $stock = $variant['stockQuantity'] ?? 0;
                    $status = $variant['stockStatus'] ?? 'Unknown';
                    $this->line("- Beden: $size, Stok: $stock, Durum: $status");
                }
            } else {
                $this->line('Varyant bulunamadı');
            }
        } else {
            $this->error('Ürün bulunamadı!');
        }
        $this->info('Kontrol tamamlandı.');
        return 0;
    }
} 