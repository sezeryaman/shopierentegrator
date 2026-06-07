<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderLineItem;
use App\Models\Barcode;
use App\Services\ShopierService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncShopierOrders extends Command
{
    protected $signature = 'shopier:sync-orders {--days=2 : Kaç günlük sipariş çekilecek}';
    protected $description = 'Shopier API\'den son siparişleri hızlıca senkronize eder';

    public function handle(ShopierService $shopierService): int
    {
        $days = (int) $this->option('days');
        $now = Carbon::now();
        $dateFrom = $now->copy()->subDays($days)->format('Y-m-d');
        $dateTo = $now->format('Y-m-d');

        $this->info("Shopier siparişleri çekiliyor ({$dateFrom} → {$dateTo})...");
        Log::info('Shopier hızlı senkron başladı', compact('dateFrom', 'dateTo'));

        try {
            $apiOrders = $shopierService->getAllOrders($dateFrom, $dateTo, true);
        } catch (\Throwable $e) {
            $this->error('Shopier API hatası: ' . $e->getMessage());
            Log::error('Shopier hızlı senkron API hatası', ['error' => $e->getMessage()]);
            return self::FAILURE;
        }

        $apiTotal = count($apiOrders);
        $this->info("API'den {$apiTotal} sipariş alındı.");

        if ($apiTotal === 0) {
            $this->info('Yeni sipariş yok.');
            return self::SUCCESS;
        }

        // Mevcut Shopier ID'lerini al
        $existingIds = Order::where('order_type', 'shopier')
            ->pluck('shopier_id')
            ->map(fn($id) => (string) $id)
            ->flip()
            ->toArray();

        $synced = 0;
        $skipped = 0;

        foreach ($apiOrders as $apiOrder) {
            $raw = isset($apiOrder['order']) && is_array($apiOrder['order']) ? $apiOrder['order'] : $apiOrder;
            $shopierId = (string) ($raw['id'] ?? $raw['order_id'] ?? $raw['orderId'] ?? $raw['orderID'] ?? '');

            if ($shopierId === '' || isset($existingIds[$shopierId])) {
                $skipped++;
                continue;
            }

            try {
                $order = $this->createOrder($raw, $shopierId, $now);

                // Detay çek → line items
                $detail = $shopierService->getOrder($shopierId);
                $lineItems = $this->extractLineItems($detail);
                if (empty($lineItems)) {
                    $lineItems = $raw['lineItems'] ?? $raw['items'] ?? $raw['products'] ?? [];
                }
                $this->saveLineItems($order, $lineItems);

                $existingIds[$shopierId] = true;
                $synced++;
                usleep(50000); // 50ms
            } catch (\Throwable $e) {
                Log::warning('Shopier sipariş senkron hatası', [
                    'shopier_id' => $shopierId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("✓ {$synced} yeni sipariş eklendi, {$skipped} atlandı.");
        Log::info('Shopier hızlı senkron tamamlandı', compact('synced', 'skipped', 'apiTotal'));

        // Dashboard cache'ini temizle (yeni veriler var)
        if ($synced > 0) {
            \Illuminate\Support\Facades\Cache::forget('dashboard_data');
            \Illuminate\Support\Facades\Cache::forget('dashboard_generated_at');
        }

        return self::SUCCESS;
    }

    private function createOrder(array $raw, string $shopierId, Carbon $now): Order
    {
        $ship = $raw['shippingInfo'] ?? [];
        $totals = $raw['totals'] ?? [];
        $dateCreated = isset($raw['dateCreated']) ? Carbon::parse($raw['dateCreated']) : $now;

        $paymentMethodMap = [
            'creditCard'   => 'credit_card',
            'debitCard'    => 'debit_card',
            'cash'         => 'cash',
            'bank_transfer' => 'bank_transfer',
            'bankTransfer' => 'bank_transfer',
            'credit_card'  => 'credit_card',
            'debit_card'   => 'debit_card',
        ];
        $paymentMethod = $paymentMethodMap[$raw['paymentMethod'] ?? ''] ?? 'credit_card';

        return Order::create([
            'order_type'          => 'shopier',
            'shopier_id'          => $shopierId,
            'status'              => ($raw['status'] ?? 'unfulfilled') === 'fulfilled' ? 'fulfilled' : 'unfulfilled',
            'payment_status'      => ($raw['paymentStatus'] ?? 'unpaid') === 'paid' ? 'paid' : 'unpaid',
            'installments'        => !empty($raw['installments']),
            'date_created'        => $dateCreated,
            'currency'            => in_array(strtoupper($raw['currency'] ?? 'TRY'), ['TRY', 'USD', 'EUR']) ? strtoupper($raw['currency']) : 'TRY',
            'payment_method'      => $paymentMethod,
            'subtotal'            => (float) ($totals['subtotal'] ?? 0),
            'shipping'            => (float) ($totals['shipping'] ?? 0),
            'discount'            => (float) ($totals['discount'] ?? 0),
            'total'               => (float) ($totals['total'] ?? 0),
            'crash'               => 0,
            'credit_card'         => 0,
            'bank_transfer'       => 0,
            'customer_first_name' => $ship['firstName'] ?? null,
            'customer_last_name'  => $ship['lastName'] ?? null,
            'customer_phone'      => $ship['phone'] ?? null,
            'customer_email'      => $ship['email'] ?? null,
            'shipping_address'    => $ship['address'] ?? null,
            'shipping_city'       => $ship['city'] ?? null,
            'shipping_district'   => $ship['district'] ?? null,
            'shipping_state'      => $ship['state'] ?? null,
            'shipping_postcode'   => $ship['postcode'] ?? null,
            'shipping_country'    => $ship['country'] ?? 'Turkey',
            'note'                => $raw['note'] ?? null,
            'source'              => 'Shopier',
            'is_paid'             => ($raw['paymentStatus'] ?? 'unpaid') === 'paid',
            'created_at'          => $dateCreated,
            'updated_at'          => $dateCreated,
        ]);
    }

    private function extractLineItems(?array $response): array
    {
        if (!$response) return [];
        $raw = isset($response['order']) && is_array($response['order']) ? $response['order'] : $response;
        return $raw['lineItems'] ?? $raw['items'] ?? $raw['products'] ?? [];
    }

    private function saveLineItems(Order $order, array $lineItems): void
    {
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
            if ($productId) {
                $barcodeRecord = null;
                if ($selectionId) {
                    $barcodeRecord = Barcode::where('product_id', $productId)
                        ->where('product_type', 'variant')
                        ->where('variation_id', 'like', '%_' . $selectionId)
                        ->first();
                }
                if (!$barcodeRecord) {
                    $barcodeRecord = Barcode::where('product_id', $productId)
                        ->where('product_type', 'product')
                        ->first();
                }
                if ($barcodeRecord) {
                    $barcode = $barcodeRecord->barcode;
                }
            }

            OrderLineItem::create([
                'order_id'        => $order->id,
                'product_id'      => $productId ? (string) $productId : null,
                'product_title'   => $title,
                'product_type'    => 'physical',
                'selection_id'    => $selectionId,
                'selection_title' => $selectionTitle,
                'variation_title' => $variationTitle,
                'options'         => $options,
                'quantity'        => $qty,
                'price'           => $price,
                'original_price'  => $item['original_price'] ?? $price,
                'total'           => $total,
                'barcode'         => $barcode,
            ]);
        }
    }
}
