<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Services\ShopierService;
use App\Services\DatabaseBackupService;
use App\Models\Barcode;
use App\Models\Order;
use App\Models\OrderLineItem;
use App\Models\OptimizationRun;
use Carbon\Carbon;

class RunOptimization extends Command
{
    protected $signature = 'shopier:optimize {--force : Cron ayari kapaliysa bile calistir} {--trigger=cron : Tetikleme tipi (cron veya manual)}';
    protected $description = 'Shopier urunlerini senkronize et, barkod ata ve temizlik yap';

    private const CACHE_PROGRESS = 'optimization_progress';
    private const CACHE_LAST_RESULT = 'optimization_last_result';
    private const CACHE_CRON_ENABLED = 'optimization_cron_enabled';
    private const API_LIMIT = 50;

    public function handle(ShopierService $shopierService, DatabaseBackupService $backupService): int
    {
        $cronEnabled = Cache::get(self::CACHE_CRON_ENABLED, true);
        $triggerType = $this->option('trigger');

        if ($triggerType === 'cron' && !$cronEnabled && !$this->option('force')) {
            $this->info('Optimizasyon cron\'u devre disi. --force ile zorlayabilirsiniz.');
            return 0;
        }

        $currentProgress = Cache::get(self::CACHE_PROGRESS);
        if ($currentProgress && ($currentProgress['status'] ?? '') === 'running') {
            $this->error('Optimizasyon zaten calisiyor.');
            return 1;
        }

        $run = OptimizationRun::create([
            'status' => 'running',
            'started_at' => now(),
            'trigger_type' => $triggerType === 'manual' ? 'manual' : 'cron',
        ]);

        $totals = [
            'scanned' => 0,
            'synced' => 0,
            'updated' => 0,
            'barcodes_assigned' => 0,
            'cleaned' => 0,
            'orders_synced' => 0,
        ];

        try {
            Log::info('Optimizasyon baslatildi', ['run_id' => $run->id, 'trigger' => $triggerType]);

            // Step 1: Backup
            $this->updateProgress('running', 'Yedek aliniyor...', 0, 'backup');
            $backupResult = $backupService->backupBarcodesTable();
            if (!$backupResult['success']) {
                throw new \Exception('Yedek alinamadi: ' . ($backupResult['error'] ?? 'Bilinmeyen hata'));
            }
            $this->info('Yedek alindi: ' . $backupResult['filename']);

            // Step 2: Sync products from Shopier
            $this->updateProgress('running', 'Urunler Shopier\'dan senkronize ediliyor...', 5, 'sync');
            $syncResult = $this->syncProducts($shopierService);
            $totals['scanned'] = $syncResult['scanned'];
            $totals['synced'] = $syncResult['synced'];
            $totals['updated'] = $syncResult['updated'];
            $totals['barcodes_assigned'] = $syncResult['barcodesAssigned'];
            $this->info("Senkronizasyon: {$totals['scanned']} tarandi, {$totals['synced']} yeni, {$totals['updated']} guncellendi");

            // Step 3: Assign barcodes to entries that were previously missing them
            $this->updateProgress('running', 'Eksik barkodlar kontrol ediliyor...', 70, 'barcode');
            $extraBarcodes = $this->assignMissingBarcodes();
            $totals['barcodes_assigned'] += $extraBarcodes;
            $this->info("Barkod atama: {$totals['barcodes_assigned']} barkod atandi (sync: {$syncResult['barcodesAssigned']}, ek: {$extraBarcodes})");

            // Step 4: Cleanup products not found in API (API çağrısı yok, syncProducts'tan gelen ID seti kullanılır)
            $this->updateProgress('running', 'API\'de olmayan urunler temizleniyor...', 80, 'cleanup');
            $totals['cleaned'] = $this->cleanupNotFound($syncResult['apiProductIds']);
            $this->info("Temizlik: {$totals['cleaned']} kayit silindi");

            // Step 5: Sync Shopier orders to database
            $this->updateProgress('running', 'Shopier siparisleri veritabanina kaydediliyor...', 88, 'orders_sync');
            $orderSyncResult = $this->syncShopierOrders($shopierService);
            $totals['orders_synced'] = $orderSyncResult['synced'];
            $totals['orders_api_total'] = $orderSyncResult['api_total'];
            $this->info("Shopier siparis senkronu: API'den {$totals['orders_api_total']} siparis, {$totals['orders_synced']} yeni eklendi");

            // Step 6: Backfill images for existing barcodes with CDN URLs
            $this->updateProgress('running', 'Mevcut urun gorselleri yerel sunucuya indiriliyor...', 92, 'image_backfill');
            $imageBackfillResult = $this->backfillBarcodeImages();
            $totals['images_downloaded'] = $imageBackfillResult['downloaded'];
            $this->info("Gorsel backfill: {$imageBackfillResult['total']} barcode kontrol edildi, {$imageBackfillResult['downloaded']} gorsel indirildi");

            // Step 7: Backfill line items for existing Shopier orders without products
            $this->updateProgress('running', 'Mevcut siparislerin urunleri dolduruluyor...', 96, 'backfill');
            $backfillResult = $this->backfillShopierOrderLineItems($shopierService);
            $totals['orders_backfilled'] = $backfillResult['filled'];
            $this->info("Line item backfill: {$backfillResult['total']} siparis kontrol edildi, {$backfillResult['filled']} dolduruldu");

            // Finalize
            $run->update([
                'status' => 'completed',
                'completed_at' => now(),
                'total_scanned' => $totals['scanned'],
                'total_synced' => $totals['synced'],
                'total_updated' => $totals['updated'],
                'total_barcodes_assigned' => $totals['barcodes_assigned'],
                'total_cleaned' => $totals['cleaned'],
                'details' => [
                    'backup_file' => $backupResult['filename'] ?? null,
                    'orders_synced' => $totals['orders_synced'],
                    'orders_api_total' => $totals['orders_api_total'] ?? 0,
                    'orders_backfilled' => $totals['orders_backfilled'] ?? 0,
                    'images_downloaded' => $totals['images_downloaded'] ?? 0,
                ],
            ]);

            $this->updateProgress('completed', 'Optimizasyon tamamlandi', 100, 'done', $totals);
            Cache::put(self::CACHE_LAST_RESULT, $run->fresh()->toArray(), 86400);

            Log::info('Optimizasyon tamamlandi', $totals);
            $this->info('Optimizasyon basariyla tamamlandi.');
            return 0;

        } catch (\Exception $e) {
            Log::error('Optimizasyon hatasi', ['error' => $e->getMessage(), 'run_id' => $run->id]);

            $run->update([
                'status' => 'failed',
                'completed_at' => now(),
                'total_scanned' => $totals['scanned'],
                'total_synced' => $totals['synced'],
                'total_updated' => $totals['updated'],
                'total_barcodes_assigned' => $totals['barcodes_assigned'],
                'total_cleaned' => $totals['cleaned'],
                'details' => [
                    'orders_synced' => $totals['orders_synced'] ?? 0,
                    'orders_api_total' => $totals['orders_api_total'] ?? 0,
                ],
                'error_message' => $e->getMessage(),
            ]);

            $this->updateProgress('failed', 'Hata: ' . $e->getMessage(), 0, 'error');
            Cache::put(self::CACHE_LAST_RESULT, $run->fresh()->toArray(), 86400);

            $this->error('Optimizasyon hatasi: ' . $e->getMessage());
            return 1;
        }
    }

    private function syncProducts(ShopierService $shopierService): array
    {
        $existingBarcodes = Barcode::all()->keyBy(function ($b) {
            return $b->product_id . '_' . $b->product_type . '_' . ($b->variation_id ?? '');
        });

        $page = 1;
        $scanned = 0;
        $synced = 0;
        $updated = 0;
        $barcodesAssigned = 0;
        $totalPages = 1;
        $apiProductIds = []; // API'den gelen tüm product ID'leri (cleanup için)

        do {
            $response = $shopierService->getProducts(self::API_LIMIT, $page);

            if (!isset($response['products']) || !is_array($response['products'])) {
                break;
            }

            $products = $response['products'];
            $scanned += count($products);

            $pagination = $response['pagination'] ?? [];
            $currentPage = $pagination['current_page'] ?? $page;
            $totalPages = $pagination['total_pages'] ?? 1;

            $newRows = [];

            foreach ($products as $product) {
                $productId = $product['id'];
                $apiProductIds[] = (string) $productId; // Cleanup için kaydet
                $key = $productId . '_product_';

                if (!$existingBarcodes->has($key)) {
                    $newRows[] = array_merge($this->buildProductData($product), [
                        'barcode' => Barcode::generateUniqueBarcode(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $synced++;
                    $barcodesAssigned++;
                } else {
                    $existingBarcodes->get($key)->update($this->buildProductUpdateData($product, $existingBarcodes->get($key)));
                    $updated++;
                }

                if (!empty($product['variants'])) {
                    foreach ($product['variants'] as $variant) {
                        $variationId = $variant['variationId'][0] . '_' . $variant['selectionId'][0];
                        $vKey = $productId . '_variant_' . $variationId;

                        if (!$existingBarcodes->has($vKey)) {
                            $newRows[] = array_merge($this->buildVariantData($product, $variant, $variationId), [
                                'barcode' => Barcode::generateUniqueBarcode(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                            $synced++;
                            $barcodesAssigned++;
                        } else {
                            $existingBarcodes->get($vKey)->update($this->buildVariantUpdateData($product, $variant, $existingBarcodes->get($vKey)));
                            $updated++;
                        }
                    }
                }
            }

            if (!empty($newRows)) {
                foreach (array_chunk($newRows, 100) as $chunk) {
                    Barcode::insert($chunk);
                }
                $newlyInserted = Barcode::whereIn('product_id', array_unique(array_column($newRows, 'product_id')))->get();
                foreach ($newlyInserted as $b) {
                    $existingBarcodes->put($b->product_id . '_' . $b->product_type . '_' . ($b->variation_id ?? ''), $b);
                }
            }

            $progress = $totalPages > 0 ? 5 + (int) (($currentPage / $totalPages) * 60) : 65;
            $this->updateProgress('running', "Sayfa {$currentPage}/{$totalPages} islendi", $progress, 'sync', [
                'scanned' => $scanned, 'synced' => $synced, 'updated' => $updated,
                'current_page' => $currentPage, 'total_pages' => $totalPages,
            ]);

            $page++;
            usleep(100000); // 100ms (429 yok, 300ms gereksizdi)

        } while ($currentPage < $totalPages);

        return compact('scanned', 'synced', 'updated', 'barcodesAssigned', 'apiProductIds');
    }

    private function assignMissingBarcodes(): int
    {
        $missing = Barcode::whereNull('barcode')->orWhere('barcode', '')->get();
        $assigned = 0;

        foreach ($missing as $record) {
            $record->update(['barcode' => Barcode::generateUniqueBarcode()]);
            $assigned++;
        }

        return $assigned;
    }

    /**
     * API'den gelen product ID seti ile DB'yi karşılaştırır, listede olmayan barcodeları siler.
     * API çağrısı yapmaz — syncProducts() tarafından toplanan ID seti kullanılır.
     */
    private function cleanupNotFound(array $apiProductIds): int
    {
        if (empty($apiProductIds)) {
            Log::warning('cleanupNotFound: apiProductIds bos, temizlik atlanıyor');
            return 0;
        }

        $apiProductIdSet = array_flip(array_map('strval', $apiProductIds));
        $dbProductIds = Barcode::distinct()->pluck('product_id')->map(fn($id) => (string) $id)->toArray();
        $notFoundIds = array_values(array_filter($dbProductIds, fn($id) => !isset($apiProductIdSet[$id])));

        if (empty($notFoundIds)) {
            Log::info('cleanupNotFound: Silinecek kayit yok');
            return 0;
        }

        $totalCleaned = Barcode::whereIn('product_id', $notFoundIds)->delete();
        Log::info('cleanupNotFound: API\'de olmayan urunler silindi', [
            'api_product_count' => count($apiProductIds),
            'db_product_count' => count($dbProductIds),
            'deleted' => $totalCleaned,
        ]);

        return $totalCleaned;
    }

    /**
     * Shopier siparişlerini veritabanına senkronize eder.
     * Başlangıç tarihi: DB'deki en son Shopier siparişinin tarihi.
     * DB'de hiç sipariş yoksa son 1 yıl.
     */
    private function syncShopierOrders(ShopierService $shopierService): array
    {
        $now = Carbon::now();

        $latestOrder = Order::where('order_type', 'shopier')
            ->whereNotNull('date_created')
            ->orderByDesc('date_created')
            ->first();

        if ($latestOrder) {
            // En son siparişin tarihinden başla (1 gün geri al, aynı gün kaçmasın)
            $dateFrom = Carbon::parse($latestOrder->date_created)->subDay()->format('Y-m-d');
            Log::info('Shopier senkron: DB\'deki son sipariş tarihinden baslatildi', [
                'latest_shopier_id' => $latestOrder->shopier_id,
                'latest_date' => $latestOrder->date_created,
                'date_from' => $dateFrom,
            ]);
        } else {
            // DB'de hiç sipariş yok, 1 yıllık veri çek
            $dateFrom = $now->copy()->subYear()->format('Y-m-d');
            Log::info('Shopier senkron: DB bos, 1 yillik veri cekilecek', ['date_from' => $dateFrom]);
        }

        $dateTo = $now->format('Y-m-d');

        $apiOrders = $shopierService->getAllOrders($dateFrom, $dateTo, true);
        $apiTotal = count($apiOrders);
        // Mevcut Shopier id'leri string key ile (API ile karşılaştırma tutarlı olsun)
        $existingShopierIds = Order::where('order_type', 'shopier')->pluck('shopier_id')->map(function ($id) {
            return (string) $id;
        })->flip()->toArray();
        $synced = 0;
        $skippedEmptyId = 0;
        $skippedAlreadyExists = 0;

        Log::info('Shopier sipariş senkronu başladı', [
            'api_orders_count' => $apiTotal,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'existing_count' => count($existingShopierIds),
        ]);
        if ($apiTotal > 0) {
            $first = $apiOrders[0];
            $firstRaw = isset($first['order']) && is_array($first['order']) ? $first['order'] : $first;
            $firstId = $firstRaw['id'] ?? $firstRaw['order_id'] ?? $firstRaw['orderId'] ?? $firstRaw['orderID'] ?? null;
            Log::info('Shopier ilk sipariş', [
                'top_keys' => array_keys($first),
                'data_keys' => array_keys($firstRaw),
                'id_raw' => $firstId,
                'id_string' => $firstId !== null ? (string) $firstId : 'null',
            ]);
        }

        foreach ($apiOrders as $apiOrder) {
            // Liste bazen siparişi "order" altında dönebilir; düz obje ise doğrudan alanlara bak
            $raw = isset($apiOrder['order']) && is_array($apiOrder['order']) ? $apiOrder['order'] : $apiOrder;
            $shopierId = $raw['id'] ?? $raw['order_id'] ?? $raw['orderId'] ?? $raw['orderID'] ?? null;
            $shopierId = $shopierId !== null ? (string) $shopierId : '';
            if ($shopierId === '') {
                $skippedEmptyId++;
                continue;
            }
            if (isset($existingShopierIds[$shopierId])) {
                $skippedAlreadyExists++;
                continue;
            }

            try {
                $ship = $raw['shippingInfo'] ?? [];
                $totals = $raw['totals'] ?? [];
                $dateCreated = isset($raw['dateCreated']) ? Carbon::parse($raw['dateCreated']) : $now;

                $paymentMethodRaw = $raw['paymentMethod'] ?? null;
                $paymentMethodMap = [
                    'creditCard'   => 'credit_card',
                    'debitCard'    => 'debit_card',
                    'cash'         => 'cash',
                    'bank_transfer'=> 'bank_transfer',
                    'bankTransfer' => 'bank_transfer',
                    'credit_card'  => 'credit_card',
                    'debit_card'   => 'debit_card',
                ];
                $paymentMethod = $paymentMethodMap[$paymentMethodRaw] ?? 'credit_card';

                $order = Order::create([
                    'order_type' => 'shopier',
                    'shopier_id' => $shopierId,
                    'status' => ($raw['status'] ?? 'unfulfilled') === 'fulfilled' ? 'fulfilled' : 'unfulfilled',
                    'payment_status' => ($raw['paymentStatus'] ?? 'unpaid') === 'paid' ? 'paid' : 'unpaid',
                    'installments' => !empty($raw['installments']),
                    'date_created' => $dateCreated,
                    'currency' => in_array(strtoupper($raw['currency'] ?? 'TRY'), ['TRY', 'USD', 'EUR']) ? strtoupper($raw['currency']) : 'TRY',
                    'payment_method' => $paymentMethod,
                    'subtotal' => (float) ($totals['subtotal'] ?? 0),
                    'shipping' => (float) ($totals['shipping'] ?? 0),
                    'discount' => (float) ($totals['discount'] ?? 0),
                    'total' => (float) ($totals['total'] ?? 0),
                    'crash' => 0,
                    'credit_card' => 0,
                    'bank_transfer' => 0,
                    'customer_first_name' => $ship['firstName'] ?? null,
                    'customer_last_name' => $ship['lastName'] ?? null,
                    'customer_phone' => $ship['phone'] ?? null,
                    'customer_email' => $ship['email'] ?? null,
                    'shipping_address' => $ship['address'] ?? null,
                    'shipping_city' => $ship['city'] ?? null,
                    'shipping_district' => $ship['district'] ?? null,
                    'shipping_state' => $ship['state'] ?? null,
                    'shipping_postcode' => $ship['postcode'] ?? null,
                    'shipping_country' => $ship['country'] ?? 'Turkey',
                    'note' => $raw['note'] ?? null,
                    'source' => 'Shopier',
                    'is_paid' => ($raw['paymentStatus'] ?? 'unpaid') === 'paid',
                    'created_at' => $dateCreated,
                    'updated_at' => $dateCreated,
                ]);

                // Fetch order detail to get line items (list API does not include lineItems)
                $detail = $shopierService->getOrder($shopierId);
                $lineItems = $this->extractLineItemsFromApiResponse($detail);
                if (empty($lineItems)) {
                    $lineItems = $raw['lineItems'] ?? $raw['items'] ?? $raw['products'] ?? [];
                }
                $this->saveLineItemsForOrder($order, $lineItems);
                usleep(50000); // 50ms

                $existingShopierIds[$shopierId] = true;
                $synced++;
            } catch (\Throwable $e) {
                Log::warning('Shopier siparis senkron hatasi', [
                    'shopier_id' => $shopierId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        if ($apiTotal > 0 && $synced === 0) {
            Log::warning('Shopier senkron: API\'den siparis geldi ama hicbiri eklenmedi', [
                'api_total' => $apiTotal,
                'skipped_empty_id' => $skippedEmptyId,
                'skipped_already_exists' => $skippedAlreadyExists,
            ]);
        }

        return ['synced' => $synced, 'api_total' => $apiTotal];
    }

    /**
     * API yanıtından line items dizisini çıkarır.
     */
    private function extractLineItemsFromApiResponse(?array $response): array
    {
        if (!$response) return [];
        $raw = isset($response['order']) && is_array($response['order']) ? $response['order'] : $response;
        return $raw['lineItems'] ?? $raw['items'] ?? $raw['products'] ?? [];
    }

    /**
     * Sipariş için line items kaydeder.
     */
    private function saveLineItemsForOrder(Order $order, array $lineItems): int
    {
        $saved = 0;
        foreach ($lineItems as $item) {
            $productId = $item['productId'] ?? $item['product_id'] ?? $item['id'] ?? null;
            $title = $item['title'] ?? $item['name'] ?? $item['product_title'] ?? 'Ürün';
            $qty = (int) ($item['quantity'] ?? $item['qty'] ?? 1);
            $price = (float) ($item['price'] ?? $item['unit_price'] ?? 0);
            $total = (float) ($item['total'] ?? $item['subtotal'] ?? ($qty * $price));

            $selection = $item['selection'] ?? [];
            $options = !empty($selection) ? $selection : null;
            $selectionId = null;
            $variationTitle = null;
            $selectionTitle = null;
            if (!empty($selection) && is_array($selection)) {
                $first = $selection[0] ?? [];
                $selectionId = $first['id'] ?? null;
                $variationTitle = $first['variationTitle'] ?? null;
                $selectionTitle = $first['title'] ?? null;
            }

            $barcode = null;
            $imageUrl = '';
            if ($productId) {
                $barcodeRecord = null;
                // selectionId varsa variation_id kolonunun sonundaki hash ile eşleştir
                if ($selectionId) {
                    $barcodeRecord = Barcode::where('product_id', $productId)
                        ->where('product_type', 'variant')
                        ->where('variation_id', 'like', '%_' . $selectionId)
                        ->first();
                }
                // Varyant bulunamadıysa ana ürün barcode'unu kullan
                if (!$barcodeRecord) {
                    $barcodeRecord = Barcode::where('product_id', $productId)
                        ->where('product_type', 'product')
                        ->first();
                }
                if ($barcodeRecord) {
                    $barcode = $barcodeRecord->barcode;
                    $localImage = $barcodeRecord->image_url ?? '';
                    if ($localImage && !str_starts_with($localImage, 'http')) {
                        $imageUrl = $localImage;
                    } elseif ($localImage) {
                        $imageUrl = $this->downloadProductImage($localImage, $productId);
                    }
                }
            }

            OrderLineItem::create([
                'order_id' => $order->id,
                'product_id' => $productId ? (string) $productId : null,
                'product_title' => $title,
                'product_type' => 'physical',
                'selection_id' => $selectionId,
                'selection_title' => $selectionTitle,
                'variation_title' => $variationTitle,
                'options' => $options,
                'quantity' => $qty,
                'price' => $price,
                'original_price' => $item['original_price'] ?? $price,
                'total' => $total,
                'barcode' => $barcode,
                'image_url' => $imageUrl,
            ]);
            $saved++;
        }
        return $saved;
    }

    /**
     * Line item'ı olmayan mevcut Shopier siparişlerini Http::pool() ile concurrent API çağrılarıyla doldurur.
     * Batch boyutu: 10 concurrent request, aralarında 300ms bekleme.
     */
    private function backfillShopierOrderLineItems(ShopierService $shopierService): array
    {
        $ordersWithoutItems = Order::where('order_type', 'shopier')
            ->whereDoesntHave('lineItems')
            ->orderByDesc('date_created')
            ->get();

        $total = $ordersWithoutItems->count();
        $filled = 0;
        $processed = 0;

        Log::info('Shopier line item backfill basladi', ['orders_without_items' => $total]);

        $batches = array_chunk($ordersWithoutItems->all(), 10);
        $bearerToken = config('services.shopier.token') ?: env('SHOPIER_TOKEN');

        foreach ($batches as $batchIndex => $batch) {
            try {
                $responses = \Illuminate\Support\Facades\Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($batch, $bearerToken) {
                    foreach ($batch as $order) {
                        $pool->as($order->shopier_id)
                            ->timeout(20)
                            ->withHeaders(['Authorization' => 'Bearer ' . $bearerToken, 'Accept' => 'application/json'])
                            ->get('https://api.shopier.com/v1/orders/' . $order->shopier_id);
                    }
                });

                foreach ($batch as $order) {
                    $processed++;
                    try {
                        $response = $responses[$order->shopier_id];
                        if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                            $lineItems = $this->extractLineItemsFromApiResponse($response->json());
                            if (!empty($lineItems)) {
                                $this->saveLineItemsForOrder($order, $lineItems);
                                $filled++;
                            }
                        } else {
                            Log::warning('Shopier line item backfill: siparis detayi alinamadi', ['shopier_id' => $order->shopier_id]);
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Shopier line item backfill hatasi', ['shopier_id' => $order->shopier_id, 'error' => $e->getMessage()]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Shopier line item backfill batch hatasi', ['batch' => $batchIndex, 'error' => $e->getMessage()]);
            }

            $progress = 96 + (int) (($processed) / max($total, 1) * 2);
            $this->updateProgress('running', "Line item dolduruluyor: {$processed}/{$total}", min($progress, 98), 'backfill');

            usleep(300000); // Batch arası 300ms (rate limit güvenliği)
        }

        Log::info('Shopier line item backfill tamamlandi', ['total' => $total, 'filled' => $filled]);

        return ['total' => $total, 'filled' => $filled];
    }

    private function updateProgress(string $status, string $message, int $progress, string $step, array $extra = []): void
    {
        $existing = Cache::get(self::CACHE_PROGRESS, []);
        Cache::put(self::CACHE_PROGRESS, array_merge([
            'status' => $status,
            'message' => $message,
            'progress' => $progress,
            'step' => $step,
            'started_at' => $existing['started_at'] ?? now()->toISOString(),
        ], $extra), 7200);
    }

    private function buildProductData(array $product): array
    {
        $remoteUrl = $product['media'][0]['url'] ?? '';
        $localImage = $remoteUrl ? $this->downloadProductImage($remoteUrl, $product['id']) : '';

        return [
            'product_id' => $product['id'],
            'product_type' => 'product',
            'variation_id' => null,
            'product_name' => $product['title'] ?? null,
            'category_id' => $product['categories'][0]['id'] ?? null,
            'category_name' => $product['categories'][0]['title'] ?? null,
            'price' => $product['priceData']['price'] ?? null,
            'discounted_price' => $product['priceData']['discountedPrice'] ?? null,
            'shipping_cost' => $product['priceData']['shippingPrice'] ?? null,
            'stock_status' => $product['stockStatus'] ?? 'outOfStock',
            'stock_quantity' => (int) ($product['stockQuantity'] ?? 0),
            'image_url' => $localImage,
            'description' => $product['description'] ?? null,
            'sku' => $product['sku'] ?? null,
            'shopier_created_at' => isset($product['dateCreated']) ? \Carbon\Carbon::parse($product['dateCreated']) : null,
        ];
    }

    private function buildProductUpdateData(array $product, Barcode $existing): array
    {
        return [
            'product_name' => $product['title'] ?? $existing->product_name,
            'category_id' => $product['categories'][0]['id'] ?? $existing->category_id,
            'category_name' => $product['categories'][0]['title'] ?? $existing->category_name,
            'price' => $product['priceData']['price'] ?? $existing->price,
            'discounted_price' => $product['priceData']['discountedPrice'] ?? $existing->discounted_price,
            'shipping_cost' => $product['priceData']['shippingPrice'] ?? $existing->shipping_cost,
            'stock_status' => $product['stockStatus'] ?? $existing->stock_status,
            'stock_quantity' => isset($product['stockQuantity']) ? (int) $product['stockQuantity'] : $existing->stock_quantity,
            'image_url' => $existing->image_url,
            'description' => $product['description'] ?? $existing->description,
            'sku' => $product['sku'] ?? $existing->sku,
            'shopier_created_at' => isset($product['dateCreated']) ? \Carbon\Carbon::parse($product['dateCreated']) : $existing->shopier_created_at,
        ];
    }

    private function buildVariantData(array $product, array $variant, string $variationId): array
    {
        $remoteUrl = $product['media'][0]['url'] ?? '';
        $localImage = $remoteUrl ? $this->downloadProductImage($remoteUrl, $product['id']) : '';

        return [
            'product_id' => $product['id'],
            'product_type' => 'variant',
            'variation_id' => $variationId,
            'product_name' => ($product['title'] ?? '') . ' - ' . ($variant['variationTitle'][0] ?? '') . ' / ' . ($variant['selectionTitle'][0] ?? ''),
            'category_id' => $product['categories'][0]['id'] ?? null,
            'category_name' => $product['categories'][0]['title'] ?? null,
            'price' => $variant['priceData']['price'] ?? $product['priceData']['price'] ?? null,
            'discounted_price' => $variant['priceData']['discountedPrice'] ?? $product['priceData']['discountedPrice'] ?? null,
            'shipping_cost' => $variant['priceData']['shippingPrice'] ?? $product['priceData']['shippingPrice'] ?? null,
            'stock_status' => $variant['stockStatus'] ?? $product['stockStatus'] ?? 'outOfStock',
            'stock_quantity' => (int) ($variant['stockQuantity'] ?? 0),
            'image_url' => $localImage,
            'description' => $product['description'] ?? null,
            'sku' => $variant['sku'] ?? $product['sku'] ?? null,
            'shopier_created_at' => isset($product['dateCreated']) ? \Carbon\Carbon::parse($product['dateCreated']) : null,
        ];
    }

    private function buildVariantUpdateData(array $product, array $variant, Barcode $existing): array
    {
        return [
            'product_name' => ($product['title'] ?? '') . ' - ' . ($variant['variationTitle'][0] ?? '') . ' / ' . ($variant['selectionTitle'][0] ?? ''),
            'category_id' => $product['categories'][0]['id'] ?? $existing->category_id,
            'category_name' => $product['categories'][0]['title'] ?? $existing->category_name,
            'price' => $variant['priceData']['price'] ?? $product['priceData']['price'] ?? $existing->price,
            'discounted_price' => $variant['priceData']['discountedPrice'] ?? $product['priceData']['discountedPrice'] ?? $existing->discounted_price,
            'shipping_cost' => $variant['priceData']['shippingPrice'] ?? $product['priceData']['shippingPrice'] ?? $existing->shipping_cost,
            'stock_status' => $variant['stockStatus'] ?? $product['stockStatus'] ?? $existing->stock_status,
            'stock_quantity' => isset($variant['stockQuantity']) ? (int) $variant['stockQuantity'] : $existing->stock_quantity,
            'image_url' => $existing->image_url,
            'description' => $product['description'] ?? $existing->description,
            'sku' => $variant['sku'] ?? $product['sku'] ?? $existing->sku,
            'shopier_created_at' => isset($product['dateCreated']) ? \Carbon\Carbon::parse($product['dateCreated']) : $existing->shopier_created_at,
        ];
    }

    /**
     * Ürün görselini CDN'den indirir, local storage'a kaydeder.
     * Zaten indirilmişse tekrar indirmez.
     * Döner: '/storage/products/shopier_{id}.{ext}' veya ''
     */
    private function downloadProductImage(string $remoteUrl, string $productId): string
    {
        if (empty($remoteUrl)) return '';

        try {
            $ext = strtolower(pathinfo(parse_url($remoteUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
            if (empty($ext) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $ext = 'jpg';
            }

            $filename = 'shopier_' . $productId . '.' . $ext;
            $storagePath = 'products/' . $filename;

            // Zaten varsa tekrar indirme
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($storagePath)) {
                return '/storage/' . $storagePath;
            }

            $response = \Illuminate\Support\Facades\Http::timeout(15)->get($remoteUrl);
            if ($response->successful()) {
                \Illuminate\Support\Facades\Storage::disk('public')->put($storagePath, $response->body());
                return '/storage/' . $storagePath;
            }
        } catch (\Throwable $e) {
            Log::warning('Urun gorseli indirilemedi', [
                'url' => $remoteUrl,
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);
        }

        return '';
    }

    /**
     * CDN URL'si olan mevcut barcodeların görsellerini Http::pool() ile concurrent indirip yerel sunucuya kaydeder.
     * CDN için Shopier API rate limiti yoktur, 20'li concurrent batch kullanılır.
     */
    private function backfillBarcodeImages(): array
    {
        // 1. Local path olup dosyası silinmiş barcodeları bul → CDN URL'ye geri al
        $localBarcodes = Barcode::whereNotNull('image_url')
            ->where('image_url', 'like', '/storage/%')
            ->select('id', 'product_id', 'image_url')
            ->get();

        $missingCount = 0;
        foreach ($localBarcodes as $b) {
            $diskPath = str_replace('/storage/', '', $b->image_url);
            if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($diskPath)) {
                // Dosya yok → image_url'yi boşalt, aşağıdaki CDN adımında API'den tekrar çekilecek
                Barcode::where('product_id', $b->product_id)->update(['image_url' => '']);
                $missingCount++;
            }
        }

        if ($missingCount > 0) {
            Log::info('Gorsel backfill: Dosyası eksik barcodelar sıfırlandı', ['count' => $missingCount]);
        }

        // 2. CDN URL'li VEYA görseli boş olan barcodeları bul
        $cdnBarcodes = Barcode::where(function ($q) {
                $q->where('image_url', 'like', 'http%')
                  ->orWhere('image_url', '')
                  ->orWhereNull('image_url');
            })
            ->whereNotNull('product_id')
            ->select('product_id', 'image_url')
            ->get()
            ->unique('product_id')
            ->values();

        $total = $cdnBarcodes->count();
        $downloaded = 0;
        $processed = 0;

        Log::info('Barcode gorsel backfill basladi', ['unique_products' => $total, 'missing_reset' => $missingCount]);

        // CDN URL'si olanları ayır, boş olanları ayır
        $withCdnUrl = $cdnBarcodes->filter(fn($b) => !empty($b->image_url) && str_starts_with($b->image_url, 'http'))->values();
        $withoutUrl = $cdnBarcodes->filter(fn($b) => empty($b->image_url))->values();

        // A) CDN URL'li olanları pool ile indir
        foreach (array_chunk($withCdnUrl->all(), 20) as $batchIndex => $batch) {
            try {
                $responses = \Illuminate\Support\Facades\Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($batch) {
                    foreach ($batch as $b) {
                        $pool->as($b->product_id)->timeout(15)->get($b->image_url);
                    }
                });

                foreach ($batch as $b) {
                    $processed++;
                    try {
                        $response = $responses[$b->product_id];
                        if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                            $ext = strtolower(pathinfo(parse_url($b->image_url, PHP_URL_PATH), PATHINFO_EXTENSION));
                            if (empty($ext) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                                $ext = 'jpg';
                            }
                            $filename = 'shopier_' . $b->product_id . '.' . $ext;
                            $storagePath = 'products/' . $filename;
                            \Illuminate\Support\Facades\Storage::disk('public')->put($storagePath, $response->body());
                            $localPath = '/storage/' . $storagePath;
                            Barcode::where('product_id', $b->product_id)->update(['image_url' => $localPath]);
                            $downloaded++;
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Gorsel indirme hatasi', ['product_id' => $b->product_id, 'error' => $e->getMessage()]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Gorsel backfill batch hatasi', ['batch' => $batchIndex, 'error' => $e->getMessage()]);
            }

            if ($batchIndex % 5 === 0) {
                $progress = 92 + (int) ($processed / max($total, 1) * 3);
                $this->updateProgress('running', "Gorsel indiriliyor: {$processed}/{$total}", min($progress, 95), 'image_backfill');
            }
            usleep(50000);
        }

        // B) image_url boş olanlar → Shopier API'den görsel URL al ve indir
        if ($withoutUrl->isNotEmpty()) {
            $shopierService = app(\App\Services\ShopierService::class);
            foreach ($withoutUrl as $b) {
                $processed++;
                try {
                    $productData = $shopierService->getProduct($b->product_id);
                    $remoteUrl = $productData['media'][0]['url'] ?? null;
                    if ($remoteUrl) {
                        $localPath = $this->downloadProductImage($remoteUrl, $b->product_id);
                        if ($localPath) {
                            Barcode::where('product_id', $b->product_id)->update(['image_url' => $localPath]);
                            $downloaded++;
                        }
                    }
                    usleep(100000); // 100ms API rate limit
                } catch (\Throwable $e) {
                    Log::warning('Gorsel API backfill hatasi', ['product_id' => $b->product_id, 'error' => $e->getMessage()]);
                }
            }
        }

        Log::info('Barcode gorsel backfill tamamlandi', ['total' => $total, 'downloaded' => $downloaded]);

        return ['total' => $total, 'downloaded' => $downloaded];
    }
}
