<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Client;

class ShopierService
{
    private $baseUrl = 'https://api.shopier.com/v1';
    private $bearerToken;
    protected $client;
    protected $lastError; // Son hata mesajını saklamak için

    public function __construct()
    {
        $this->bearerToken = config('services.shopier.token') ?: env('SHOPIER_TOKEN');
        $this->client = new Client([
            'base_uri' => 'https://api.shopier.com',
            'headers' => [
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ],
            'timeout' => 15,
            'http_errors' => false,
            'verify' => true,
            'connect_timeout' => 10
        ]);
        $this->lastError = null;
    }

    /**
     * Son hata mesajını döndür
     */
    public function getLastError()
    {
        return $this->lastError;
    }

    /**
     * Cache anahtarı oluşturur
     */
    private function getCacheKey($method, $params = [])
    {
        return 'shopier_' . $method . '_' . md5(serialize($params));
    }

    /**
     * Cache süresini belirler (dakika cinsinden)
     */
    private function getCacheDuration($method)
    {
        $durations = [
            'orders' => 1,       // Siparişler 1 dakika cache (test için)
            'categories' => 60, // Kategoriler 1 saat cache
            'shippings' => 10,   // Kargo 10 dakika cache
            'discounts' => 60   // İndirimler 1 saat cache
        ];

        return $durations[$method] ?? 5;
    }

    public function getProducts($limit = 20, $page = 1, $search = null)
    {
        $maxRetries = 3;
        $emptyResponse = [
            'products' => [],
            'pagination' => [
                'current_page' => $page,
                'limit' => $limit,
                'total_pages' => 1,
                'total_items' => 0
            ]
        ];

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $params = [
                    'limit' => $limit,
                    'page' => $page
                ];
                if ($search) {
                    $params['q'] = $search;
                }

                Log::info('Shopier API Request', [
                    'method' => 'GET',
                    'url' => $this->baseUrl . '/products',
                    'params' => $params,
                    'attempt' => $attempt
                ]);

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->bearerToken,
                    'Accept' => 'application/json',
                ])->get($this->baseUrl . '/products', $params);

                if ($response->status() === 429) {
                    $retryAfter = (int) ($response->header('Retry-After') ?? 5);
                    Log::warning('Shopier API Rate Limited (getProducts)', [
                        'retry_after' => $retryAfter,
                        'attempt' => $attempt,
                        'page' => $page
                    ]);
                    if ($attempt < $maxRetries) {
                        sleep($retryAfter);
                        continue;
                    }
                    return $emptyResponse;
                }

                if (!$response->successful()) {
                    Log::error('Shopier API Error', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                        'attempt' => $attempt
                    ]);
                    if ($attempt < $maxRetries) {
                        sleep(1);
                        continue;
                    }
                    return $emptyResponse;
                }

                $data = $response->json();
                if (json_last_error() !== JSON_ERROR_NONE) {
                    Log::error('Shopier API JSON decode error', [
                        'json_error' => json_last_error_msg()
                    ]);
                    return $emptyResponse;
                }

                $paginationHeaders = [
                    'current_page' => (int) $response->header('Shopier-Pagination-Page', $page),
                    'limit' => (int) $response->header('Shopier-Pagination-Limit', $limit),
                    'total_pages' => (int) $response->header('Shopier-Pagination-Total-Pages', 1),
                    'total_items' => (int) $response->header('Shopier-Pagination-Total-Items', 0)
                ];

                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'data_count' => is_array($data) ? count($data) : 0,
                    'pagination' => $paginationHeaders
                ]);

                $products = [];
                if (is_array($data) && isset($data['data'])) {
                    $products = $data['data'] ?? [];
                } else {
                    $products = is_array($data) ? $data : [];
                }

                return [
                    'products' => $products,
                    'pagination' => $paginationHeaders
                ];

            } catch (\Exception $e) {
                Log::error('Shopier API Exception', [
                    'message' => $e->getMessage(),
                    'attempt' => $attempt
                ]);
                if ($attempt < $maxRetries) {
                    sleep(1);
                    continue;
                }
                return $emptyResponse;
            }
        }

        return $emptyResponse;
    }

    public function getProduct($productId)
    {
        try {
            \Log::info('Shopier API getProduct çağrısı başladı', [
                'product_id' => $productId,
                'url' => "/v1/products/{$productId}"
            ]);

            $response = $this->client->get("/v1/products/{$productId}");

            \Log::info('Shopier API getProduct yanıtı alındı', [
                'product_id' => $productId,
                'status_code' => $response->getStatusCode(),
                'response_size' => strlen($response->getBody())
            ]);

            if ($response->getStatusCode() === 200) {
                $data = json_decode($response->getBody(), true);

                \Log::info('Shopier API getProduct başarılı', [
                    'product_id' => $productId,
                    'product_title' => $data['title'] ?? 'Bilinmiyor',
                    'has_price' => isset($data['price'])
                ]);
                $this->lastError = null; // Başarılı durumda hata mesajını temizle
                return $data;
            }

            \Log::error('Shopier API getProduct hata', [
                'product_id' => $productId,
                'status_code' => $response->getStatusCode(),
                'response_body' => $response->getBody()
            ]);

            // 404 hatası için null döndür, exception fırlatma
            if ($response->getStatusCode() === 404) {
                \Log::warning('Ürün bulunamadı (404)', ['product_id' => $productId]);
                $this->lastError = '404 - Product not found';
                return null;
            }

            $this->lastError = 'HTTP ' . $response->getStatusCode() . ' - ' . $response->getBody();
            throw new \Exception('Ürün bilgileri alınamadı: ' . $response->getStatusCode());

        } catch (\GuzzleHttp\Exception\ClientException $e) {
            // 404 hatası için özel işlem
            if ($e->getResponse() && $e->getResponse()->getStatusCode() === 404) {
                \Log::warning('Ürün bulunamadı (404) - ClientException', ['product_id' => $productId]);
                $this->lastError = '404 - Product not found';
                return null;
            }

            $statusCode = $e->getResponse() ? $e->getResponse()->getStatusCode() : 'unknown';
            $this->lastError = 'HTTP ' . $statusCode . ' - ' . $e->getMessage();

            \Log::error('Shopier API getProduct ClientException', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
                'status_code' => $statusCode
            ]);
            return null;

        } catch (\Exception $e) {
            $this->lastError = 'Exception - ' . $e->getMessage();

            \Log::error('Shopier API getProduct exception', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return null;
        }
    }

    public function createProduct($data)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'POST',
                'url' => $this->baseUrl . '/products',
                'data' => $data
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/products', $data);

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'product_id' => $result['id'] ?? null
                ]);
                return $result;
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return null;
        }
    }

    public function updateProduct($id, $data)
    {
        $maxRetries = 3;
        $retryDelay = 1; // saniye

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                Log::info('Shopier API Request', [
                    'method' => 'PUT',
                    'url' => $this->baseUrl . '/products/' . $id,
                    'data' => $data,
                    'attempt' => $attempt
                ]);

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->bearerToken,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])->put($this->baseUrl . '/products/' . $id, $data);

                if ($response->successful()) {
                    $result = $response->json();
                    Log::info('Shopier API Response', [
                        'status' => $response->status(),
                        'product_id' => $id,
                        'attempt' => $attempt
                    ]);
                    return $result;
                } else {
                    // Rate limit kontrolü
                    if ($response->status() === 429) {
                        $retryAfter = $response->header('Retry-After') ?? $retryDelay;
                        Log::warning('Shopier API Rate Limited', [
                            'status' => $response->status(),
                            'retry_after' => $retryAfter,
                            'attempt' => $attempt,
                            'product_id' => $id
                        ]);

                        if ($attempt < $maxRetries) {
                            sleep($retryAfter);
                            continue;
                        }
                    }

                    Log::error('Shopier API Error', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                        'product_id' => $id,
                        'attempt' => $attempt
                    ]);
                    return null;
                }
            } catch (\Exception $e) {
                Log::error('Shopier API Exception', [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'product_id' => $id,
                    'attempt' => $attempt
                ]);

                if ($attempt < $maxRetries) {
                    sleep($retryDelay);
                    continue;
                }

                return null;
            }
        }

        return null;
    }

    public function deleteProduct($id)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'DELETE',
                'url' => $this->baseUrl . '/products/' . $id
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->delete($this->baseUrl . '/products/' . $id);

            if ($response->successful()) {
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'product_id' => $id
                ]);
                return true;
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'product_id' => $id
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'product_id' => $id
            ]);
            return false;
        }
    }

    public function addVariant($productId, $variantData)
    {
        $maxRetries = 3;
        $retryDelay = 1; // saniye

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                Log::info('Varyant ekleme isteği gönderiliyor', [
                    'method' => 'PUT',
                    'url' => $this->baseUrl . '/products/' . $productId,
                    'action' => 'add_variant',
                    'variant_data' => $variantData,
                    'attempt' => $attempt
                ]);

                // Önce mevcut ürünü al
                $existingProduct = $this->getProduct($productId);
                if (!$existingProduct) {
                    Log::error('Shopier API Error', [
                        'message' => 'Product not found',
                        'product_id' => $productId
                    ]);
                    return null;
                }

                // Varyant zaten var mı kontrol et
                $newVariantKey = ($variantData['variationId'][0] ?? '') . '_' . ($variantData['selectionId'][0] ?? '');
                if ($this->isVariantExists($existingProduct, $newVariantKey)) {
                    Log::warning('Varyant zaten mevcut', [
                        'product_id' => $productId,
                        'variant_key' => $newVariantKey,
                        'variation_id' => $variantData['variationId'][0] ?? '',
                        'selection_id' => $variantData['selectionId'][0] ?? ''
                    ]);
                    return ['error' => 'Bu varyant zaten mevcut!'];
                }

                // Mevcut varyantları al ve temizle (priceData kaldır)
                $existingVariants = $existingProduct['variants'] ?? [];
                $cleanedExistingVariants = $this->cleanVariantsForUpdate($existingVariants);
                
                // Yeni eklenen varyantı da temizle (sadece stok bilgilerini tut)
                $cleanedNewVariant = [
                    'variationId' => $variantData['variationId'] ?? null,
                    'selectionId' => $variantData['selectionId'] ?? null,
                    'stockQuantity' => $variantData['stockQuantity'] ?? 0,
                    'stockStatus' => $variantData['stockStatus'] ?? 'outOfStock'
                ];
                
                // Tüm varyantları birleştir
                $variants = $cleanedExistingVariants;
                $variants[] = $cleanedNewVariant;

                // Toplam ürün stoğunu hesapla
                $totalProductStock = $this->calculateTotalProductStock($variants);

                // Ürünü güncelle - hem varyantları hem de toplam stok bilgilerini
                $updateData = [
                    'variants' => $variants,
                    'stockQuantity' => $totalProductStock,
                    'stockStatus' => $totalProductStock > 0 ? 'inStock' : 'outOfStock'
                ];

                Log::info('Varyant ekleme güncelleme verileri', [
                    'product_id' => $productId,
                    'total_product_stock' => $totalProductStock,
                    'product_stock_status' => $totalProductStock > 0 ? 'inStock' : 'outOfStock',
                    'variants_count' => count($variants),
                    'new_variant_stock' => $variantData['stockQuantity'] ?? 0
                ]);

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->bearerToken,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])->put($this->baseUrl . '/products/' . $productId, $updateData);

                if ($response->successful()) {
                    $result = $response->json();
                    Log::info('Varyant başarıyla eklendi', [
                        'status' => $response->status(),
                        'product_id' => $productId,
                        'variants_count' => count($variants),
                        'total_product_stock' => $totalProductStock,
                        'product_stock_status' => $totalProductStock > 0 ? 'inStock' : 'outOfStock',
                        'new_variant_stock' => $variantData['stockQuantity'] ?? 0,
                        'attempt' => $attempt
                    ]);

                    // Varyant ekleme başarısını doğrula
                    $this->verifyVariantAddition($productId, $variantData, $totalProductStock);

                    return $result;
                } else {
                    // Rate limit kontrolü
                    if ($response->status() === 429) {
                        $retryAfter = $response->header('Retry-After') ?? $retryDelay;
                        Log::warning('Shopier API Rate Limited (Varyant Ekleme)', [
                            'status' => $response->status(),
                            'retry_after' => $retryAfter,
                            'attempt' => $attempt,
                            'product_id' => $productId
                        ]);

                        if ($attempt < $maxRetries) {
                            sleep($retryAfter);
                            continue;
                        }
                    }

                    Log::error('Shopier API Error (Varyant Ekleme)', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                        'product_id' => $productId,
                        'attempt' => $attempt
                    ]);
                    return null;
                }
            } catch (\Exception $e) {
                Log::error('Shopier API Exception (Varyant Ekleme)', [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'product_id' => $productId,
                    'attempt' => $attempt
                ]);

                if ($attempt < $maxRetries) {
                    sleep($retryDelay);
                    continue;
                }

                return null;
            }
        }

        return null;
    }

    public function getCategories($limit = 50)
    {
        try {
            // Cache anahtarı oluştur
            $cacheKey = $this->getCacheKey('categories', ['limit' => $limit]);

            // Cache'den veri kontrol et
            $cachedData = Cache::get($cacheKey);
            if ($cachedData) {
                Log::info('Shopier API Response (Cached)', [
                    'status' => 200,
                    'categories_count' => is_array($cachedData) ? count($cachedData) : 0,
                    'cached' => true,
                    'cache_key' => $cacheKey
                ]);
                return $cachedData;
            }

            // API parametrelerini hazırla
            $params = [];
            if ($limit) {
                $params['limit'] = $limit;
            }

            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/categories',
                'params' => $params
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/categories', $params);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'categories_count' => is_array($data) ? count($data) : 0
                ]);

                $result = [];
                // API'den gelen veri yapısını kontrol et
                if (is_array($data) && isset($data['data'])) {
                    $result = $data['data'] ?? [];
                } else {
                    $result = is_array($data) ? $data : [];
                }

                // Veriyi cache'e kaydet
                Cache::put($cacheKey, $result, $this->getCacheDuration('categories') * 60);

                return $result;
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [];
        }
    }

    public function getVariations()
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/variations'
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/variations');

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'variations_count' => is_array($data) ? count($data) : 0
                ]);

                // API'den gelen veri yapısını kontrol et
                if (is_array($data) && isset($data['data'])) {
                    return $data['data'] ?? [];
                } else {
                    return is_array($data) ? $data : [];
                }
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [];
        }
    }

    public function getSelections()
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/selections'
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/selections');

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'selections_count' => is_array($data) ? count($data) : 0
                ]);

                // API'den gelen veri yapısını kontrol et
                if (is_array($data) && isset($data['data'])) {
                    return $data['data'] ?? [];
                } else {
                    return is_array($data) ? $data : [];
                }
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [];
        }
    }

    /**
     * Shopier siparişlerini getirir.
     * API Referans: https://developer.shopier.com/reference/introduction
     * Order model: https://developer.shopier.com/reference/the-order-model
     * Pagination: page (default 1), limit (default 10, max 50). Yanıt pagination header'larında.
     *
     * @param bool $skipCache Senkron gibi işlemlerde cache kullanma (her zaman güncel veri)
     */
    public function getOrders($limit = 20, $page = 1, $dateFrom = null, $dateTo = null, $skipCache = false)
    {
        try {
            $cacheKey = $this->getCacheKey('orders', [
                'limit' => $limit ?? 'all',
                'page' => $page,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo
            ]);

            if (!$skipCache) {
                $cachedData = Cache::get($cacheKey);
                if ($cachedData) {
                    Log::info('Shopier API Response (Cached)', [
                        'status' => 200,
                        'data_count' => is_array($cachedData['orders'] ?? []) ? count($cachedData['orders']) : 0,
                        'cached' => true,
                        'cache_key' => $cacheKey
                    ]);
                    return $cachedData;
                }
            }

            // API parametrelerini hazırla
            $params = [];

            // Tarih filtreleri varsa ekle (doğru parametre isimleri)
            if ($dateFrom) {
                $params['dateStart'] = $dateFrom . 'T00:00:00+0300';
            }
            if ($dateTo) {
                $params['dateEnd'] = $dateTo . 'T23:59:59+0300';
            }

            // Sıralama parametresi ekle
            $params['sort'] = 'dateDesc';

            // Limit ve page parametrelerini ekle
            $params['page'] = $page;
            $params['limit'] = $limit;

            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/orders',
                'params' => $params,
                'limit_applied' => $params['limit'],
                'page_applied' => $params['page'],
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/orders', $params);

            if ($response->successful()) {
                $data = $response->json();
                $data = $data === null ? [] : $data;

                // Pagination: https://developer.shopier.com/reference/pagination
                $paginationHeaders = [
                    'current_page' => (int) $response->header('Shopier-Pagination-Page', $page),
                    'limit' => (int) $response->header('Shopier-Pagination-Limit', $params['limit']),
                    'total_pages' => (int) $response->header('Shopier-Pagination-Total-Pages', 1),
                    'total_items' => (int) $response->header('Shopier-Pagination-Total-Items', 0)
                ];

                // Yanıt gövdesi: bazen { data: [] }, bazen { orders: [] }, bazen doğrudan dizi
                $orders = [];
                if (is_array($data)) {
                    if (isset($data['data']) && is_array($data['data'])) {
                        $orders = $data['data'];
                    } elseif (isset($data['orders']) && is_array($data['orders'])) {
                        $orders = $data['orders'];
                    } elseif (isset($data['results']) && is_array($data['results'])) {
                        $orders = $data['results'];
                    } elseif (array_is_list($data)) {
                        // Yanıt doğrudan sipariş dizisi [ {...}, {...} ]
                        $orders = $data;
                    } else {
                        $orders = [];
                    }
                }

                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'response_keys' => is_array($data) ? array_keys($data) : [],
                    'orders_count' => count($orders),
                    'total_items_header' => $paginationHeaders['total_items'],
                    'date_filter' => ['from' => $dateFrom, 'to' => $dateTo]
                ]);



                $result = [
                    'orders' => $orders,
                    'pagination' => $paginationHeaders
                ];

                if (!$skipCache) {
                    Cache::put($cacheKey, $result, $this->getCacheDuration('orders') * 60);
                }

                return $result;
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [
                    'orders' => [],
                    'pagination' => [
                        'current_page' => $page,
                        'limit' => $params['limit'],
                        'total_pages' => 1,
                        'total_items' => 0
                    ]
                ];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [
                'orders' => [],
                'pagination' => [
                    'current_page' => $page,
                    'limit' => $params['limit'] ?? $limit,
                    'total_pages' => 1,
                    'total_items' => 0
                ]
            ];
        }
    }

    /**
     * Sipariş verilerine ürün resimlerini ekler
     */
    public function addProductImagesToOrder($productId)
    {
        try {
            // Ürün detayını al ve resim bilgisini ekle
            $productDetail = $this->getProduct($productId);

            if (!$productDetail || !isset($productDetail['media']) || !is_array($productDetail['media']) || empty($productDetail['media'])) {
                // Varsayılan resim URL'si döndür
                return asset('not_found.png');
            }

            return $productDetail['media'][0]['url'];
        } catch (\Exception $e) {
            Log::error('Ürün resmi alınırken hata oluştu', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return asset('not_found.png');
        }
    }

    /**
     * Shopier sipariş detayını getirir
     */
    public function getOrder($id)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/orders/' . $id
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/orders/' . $id);

            if ($response->successful()) {
                $data = $response->json();

                return $data;
            } else {

                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'order_id' => $id
            ]);
            return null;
        }
    }

    /**
     * Shopier API'den kargo (shipping) kayıtlarını çeker
     */
    public function getShippings($limit = 50, $page = 1)
    {
        try {
            // Cache anahtarı oluştur
            $cacheKey = $this->getCacheKey('shippings', ['limit' => $limit, 'page' => $page]);

            // Cache'den veri kontrol et
            $cachedData = Cache::get($cacheKey);
            if ($cachedData) {
                Log::info('Shopier API Response (Cached)', [
                    'status' => 200,
                    'data_count' => is_array($cachedData) ? count($cachedData) : 0,
                    'cached' => true,
                    'cache_key' => $cacheKey
                ]);
                return $cachedData;
            }

            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/shippings',
                'params' => ['limit' => $limit, 'page' => $page]
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/shippings', [
                'limit' => $limit,
                'page' => $page
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'data_count' => is_array($data) ? count($data) : 0,
                    'data_structure' => is_array($data) ? 'array' : 'other'
                ]);

                $result = [];
                if (is_array($data) && isset($data['data'])) {
                    $result = $data['data'] ?? [];
                } else {
                    $result = is_array($data) ? $data : [];
                }

                // Veriyi cache'e kaydet
                Cache::put($cacheKey, $result, $this->getCacheDuration('shippings') * 60);

                return $result;
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [];
        }
    }

    /**
     * Shopier siparişini günceller (kargo bilgileri için)
     */
    public function updateOrder($id, $data)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'PUT',
                'url' => $this->baseUrl . '/orders/' . $id,
                'data' => $data
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->put($this->baseUrl . '/orders/' . $id, $data);

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Shopier API Response', [
                    'status' => $response->status(),
                    'order_id' => $id,
                    'result' => $result
                ]);
                return $result;
            } else {
                Log::error('Shopier API Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'order_id' => $id
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'order_id' => $id
            ]);
            return null;
        }
    }

    /**
     * Shopier siparişine kargo bilgisi ekler
     */
    public function addShippingToOrder($orderId, $shippingData)
    {
        try {
            // Önce mevcut siparişi al
            $order = $this->getOrder($orderId);
            if (!$order) {
                throw new \Exception('Sipariş bulunamadı');
            }

            // Mevcut fulfillments'ı al
            $fulfillments = $order['fulfillments'] ?? [];

            // Eğer zaten shipped status'ü varsa hiç güncelleme yapma
            $hasShipped = false;
            foreach ($fulfillments as $fulfillment) {
                if (($fulfillment['status'] ?? '') === 'shipped') {
                    $hasShipped = true;
                    break;
                }
            }

            // Eğer zaten shipped varsa, hiç güncelleme yapma
            if ($hasShipped) {
                Log::info('Shopier Order Already Shipped - No Update Needed', [
                    'order_id' => $orderId,
                    'fulfillments' => $fulfillments
                ]);
                return true; // Başarılı olarak kabul et ama güncelleme yapma
            }

            // Yeni fulfillment ekle
            $newFulfillment = [
                'company' => $shippingData['company'] ?? '',
                'trackingNumber' => $shippingData['tracking_number'] ?? '',
                'trackingUrl' => $shippingData['tracking_url'] ?? '',
                'status' => 'shipped',
                'dateCreated' => now()->toISOString(),
                'method' => $shippingData['method'] ?? 'standard',
                'type' => $shippingData['type'] ?? 'firstShipment'
            ];

            $fulfillments[] = $newFulfillment;

            // Siparişi güncelle - hem fulfillment hem de status
            $updateData = [
                'fulfillments' => $fulfillments,
                'status' => 'shipped' // Siparişin status'ünü de shipped yap
            ];

            // Eğer shippingInfo güncellenecekse ekle
            if (isset($shippingData['shipping_address']) || isset($shippingData['shipping_city'])) {
                $shippingInfo = $order['shippingInfo'] ?? [];

                if (isset($shippingData['shipping_address'])) {
                    $shippingInfo['address'] = $shippingData['shipping_address'];
                }

                if (isset($shippingData['shipping_city'])) {
                    $shippingInfo['city'] = $shippingData['shipping_city'];
                }

                $updateData['shippingInfo'] = $shippingInfo;
            }

            Log::info('Shopier Order Update - Adding Shipping and Updating Status', [
                'order_id' => $orderId,
                'update_data' => $updateData,
                'has_shipped' => $hasShipped,
                'old_status' => $order['status'] ?? 'unknown',
                'new_status' => 'shipped'
            ]);

            return $this->updateOrder($orderId, $updateData);

        } catch (\Exception $e) {
            Log::error('Shopier Add Shipping Error', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            throw $e;
        }
    }

    /**
     * Shopier ürün stok güncelleme
     * $params: [product_id, product_type, variation_id, quantity, action]
     * action: 'increase' veya 'decrease'
     */
    public function updateStock($params)
    {
        $productId = $params['product_id'];
        $productType = $params['product_type'];
        $variationId = $params['variation_id'] ?? null;
        $quantity = (int) $params['quantity'];
        $action = $params['action'] ?? 'increase';

        // Önce mevcut ürünü al
        $product = $this->getProduct($productId);
        if (!$product) {
            throw new \Exception('Shopier ürün bulunamadı: ' . $productId);
        }

        if ($productType === 'variant' && $variationId) {
            // Varyant stok güncelleme işlemi
            $updatedVariant = $this->updateVariantStockInProduct($product, $variationId, $quantity, $action);
            if (!$updatedVariant) {
                throw new \Exception('Varyant bulunamadı: ' . $variationId);
            }

            // Toplam ürün stoğunu hesapla
            $totalProductStock = $this->calculateTotalProductStock($product['variants']);

            // Varyantları API güncellemesi için temizle (priceData hatası için)
            $cleanedVariants = $this->cleanVariantsForUpdate($product['variants']);

            // Güncelleme verilerini hazırla
            $updateData = [
                'variants' => $cleanedVariants,
                'stockQuantity' => $totalProductStock,
                'stockStatus' => $totalProductStock > 0 ? 'inStock' : 'outOfStock'
            ];

        } else {
            // Ana ürün stok güncelleme işlemi
            $currentStock = $product['stockQuantity'] ?? 0;
            $newStock = $this->calculateNewStock($currentStock, $quantity, $action);

            $updateData = [
                'stockQuantity' => $newStock,
                'stockStatus' => $newStock > 0 ? 'inStock' : 'outOfStock',
            ];
        }

        // Shopier API'ye güncelleme isteği gönder
        Log::info('Stok güncelleme isteği gönderiliyor', [
            'product_id' => $productId,
            'product_type' => $productType,
            'variation_id' => $variationId,
            'quantity' => $quantity,
            'action' => $action,
            'update_data' => $updateData
        ]);

        $result = $this->updateProduct($productId, $updateData);

        if (!$result) {
            Log::error('Stok güncelleme başarısız', [
                'product_id' => $productId,
                'product_type' => $productType,
                'variation_id' => $variationId,
                'quantity' => $quantity,
                'action' => $action,
                'update_data' => $updateData
            ]);
            throw new \Exception('Shopier API stok güncelleme başarısız oldu');
        }

        // Güncelleme başarısını doğrula
        $this->verifyStockUpdate($productId, $productType, $variationId, $updateData);

        Log::info('Stok güncelleme başarılı', [
            'product_id' => $productId,
            'product_type' => $productType,
            'variation_id' => $variationId,
            'quantity' => $quantity,
            'action' => $action,
            'result' => $result
        ]);

        return $result;
    }

    /**
     * Get refunds from Shopier API
     */
    public function getRefunds($limit = 50, $page = 1)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/refunds',
                'params' => ['limit' => $limit, 'page' => $page]
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/refunds', [
                'limit' => $limit,
                'page' => $page
            ]);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Refunds Response', [
                    'status' => $response->status(),
                    'data_count' => is_array($data) ? count($data) : 0
                ]);

                return is_array($data) ? $data : [];
            } else {
                Log::error('Shopier API Refunds Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Refunds Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [];
        }
    }

    /**
     * Get a specific refund from Shopier API
     */
    public function getRefund($refundId)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/refunds/' . $refundId
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/refunds/' . $refundId);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Refund Response', [
                    'status' => $response->status(),
                    'refund_id' => $refundId
                ]);
                return $data;
            } else {
                Log::error('Shopier API Refund Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'refund_id' => $refundId
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Refund Exception', [
                'message' => $e->getMessage(),
                'refund_id' => $refundId
            ]);
            return null;
        }
    }

    /**
     * Create a refund in Shopier API
     */
    public function createRefund($orderId, $refundData)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'POST',
                'url' => $this->baseUrl . '/refunds',
                'order_id' => $orderId,
                'data' => $refundData
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/refunds', array_merge($refundData, [
                'orderId' => $orderId
            ]));

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Shopier API Refund Created', [
                    'status' => $response->status(),
                    'refund_id' => $result['id'] ?? null,
                    'order_id' => $orderId
                ]);
                return $result;
            } else {
                Log::error('Shopier API Refund Creation Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'order_id' => $orderId
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Refund Creation Exception', [
                'message' => $e->getMessage(),
                'order_id' => $orderId
            ]);
            return null;
        }
    }

    /**
     * Varyant stoğunu ürün içinde güncelle
     */
    private function updateVariantStockInProduct(&$product, $variationId, $quantity, $action)
    {
        foreach ($product['variants'] as &$variant) {
            $vKey = ($variant['variationId'][0] ?? '') . '_' . ($variant['selectionId'][0] ?? '');

            if ($vKey === $variationId) {
                $currentStock = $variant['stockQuantity'] ?? 0;
                $variant['stockQuantity'] = $this->calculateNewStock($currentStock, $quantity, $action);
                $variant['stockStatus'] = $variant['stockQuantity'] > 0 ? 'inStock' : 'outOfStock';
                return true;
            }
        }

        return false;
    }

    /**
     * Toplam ürün stoğunu hesapla
     */
    private function calculateTotalProductStock($variants)
    {
        $totalStock = 0;
        foreach ($variants as $variant) {
            $totalStock += $variant['stockQuantity'] ?? 0;
        }
        return $totalStock;
    }

    /**
     * Varyantları stok güncellemesi için temizle
     * Sadece stok ile ilgili alanları tut, priceData ve diğer alanları kaldır
     * (Shopier API hatası: variants[0].priceData must be of type object)
     */
    public function cleanVariantsForUpdate($variants)
    {
        if (!is_array($variants)) {
            return [];
        }

        return array_map(function($variant) {
            // Sadece stok güncellemesi için gerekli alanları tut
            // priceData ve diğer alanları kaldır - sadece stok bilgilerini gönder
            $cleanedVariant = [
                'variationId' => $variant['variationId'] ?? null,
                'selectionId' => $variant['selectionId'] ?? null,
                'stockQuantity' => $variant['stockQuantity'] ?? 0,
                'stockStatus' => $variant['stockStatus'] ?? 'outOfStock'
            ];

            // priceData ve diğer alanları kaldır - stok güncellemesinde gerekli değil
            return $cleanedVariant;
        }, $variants);
    }

    /**
     * Yeni stok miktarını hesapla
     */
    private function calculateNewStock($currentStock, $quantity, $action)
    {
        if ($action === 'increase') {
            return $currentStock + $quantity;
        } else {
            return max(0, $currentStock - $quantity);
        }
    }

    /**
     * Varyant zaten var mı kontrol et
     */
    private function isVariantExists($product, $variantKey)
    {
        if (!isset($product['variants']) || !is_array($product['variants'])) {
            return false;
        }

        foreach ($product['variants'] as $variant) {
            $existingVariantKey = ($variant['variationId'][0] ?? '') . '_' . ($variant['selectionId'][0] ?? '');
            if ($existingVariantKey === $variantKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * Varyant ekleme başarısını doğrula
     */
    private function verifyVariantAddition($productId, $variantData, $expectedTotalStock)
    {
        try {
            // Kısa bir bekleme süresi
            sleep(1);

            // Güncellenmiş ürünü al
            $updatedProduct = $this->getProduct($productId);
            if (!$updatedProduct) {
                Log::warning('Varyant doğrulama: Ürün bulunamadı', [
                    'product_id' => $productId
                ]);
                return;
            }

            // Yeni eklenen varyantı bul
            $newVariantKey = ($variantData['variationId'][0] ?? '') . '_' . ($variantData['selectionId'][0] ?? '');
            $foundVariant = null;

            foreach ($updatedProduct['variants'] as $variant) {
                $vKey = ($variant['variationId'][0] ?? '') . '_' . ($variant['selectionId'][0] ?? '');
                if ($vKey === $newVariantKey) {
                    $foundVariant = $variant;
                    break;
                }
            }

            $actualTotalStock = $updatedProduct['stockQuantity'] ?? 0;
            $actualVariantsCount = count($updatedProduct['variants'] ?? []);

            Log::info('Varyant ekleme doğrulama sonucu', [
                'product_id' => $productId,
                'new_variant_key' => $newVariantKey,
                'variant_found' => $foundVariant !== null,
                'expected_total_stock' => $expectedTotalStock,
                'actual_total_stock' => $actualTotalStock,
                'expected_variants_count' => count($variantData),
                'actual_variants_count' => $actualVariantsCount,
                'total_stock_match' => ($expectedTotalStock === $actualTotalStock),
                'variant_stock' => $foundVariant ? ($foundVariant['stockQuantity'] ?? 0) : 'Not Found'
            ]);

            if ($foundVariant === null) {
                Log::warning('Varyant ekleme doğrulama başarısız: Varyant bulunamadı', [
                    'product_id' => $productId,
                    'new_variant_key' => $newVariantKey
                ]);
            }

            if ($expectedTotalStock !== $actualTotalStock) {
                Log::warning('Varyant ekleme doğrulama başarısız: Toplam stok uyuşmuyor', [
                    'product_id' => $productId,
                    'expected_total_stock' => $expectedTotalStock,
                    'actual_total_stock' => $actualTotalStock
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Varyant ekleme doğrulama hatası', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Stok güncelleme başarısını doğrula
     */
    private function verifyStockUpdate($productId, $productType, $variationId, $expectedData)
    {
        try {
            // Kısa bir bekleme süresi
            sleep(1);

            // Güncellenmiş ürünü al
            $updatedProduct = $this->getProduct($productId);
            if (!$updatedProduct) {
                Log::warning('Stok doğrulama: Ürün bulunamadı', [
                    'product_id' => $productId
                ]);
                return;
            }

            if ($productType === 'variant' && $variationId) {
                // Varyant stok doğrulama
                $expectedVariantStock = null;
                foreach ($expectedData['variants'] as $variant) {
                    $vKey = ($variant['variationId'][0] ?? '') . '_' . ($variant['selectionId'][0] ?? '');
                    if ($vKey === $variationId) {
                        $expectedVariantStock = $variant['stockQuantity'] ?? 0;
                        break;
                    }
                }

                $actualVariantStock = null;
                foreach ($updatedProduct['variants'] as $variant) {
                    $vKey = ($variant['variationId'][0] ?? '') . '_' . ($variant['selectionId'][0] ?? '');
                    if ($vKey === $variationId) {
                        $actualVariantStock = $variant['stockQuantity'] ?? 0;
                        break;
                    }
                }

                $expectedTotalStock = $expectedData['stockQuantity'] ?? 0;
                $actualTotalStock = $updatedProduct['stockQuantity'] ?? 0;

                Log::info('Stok doğrulama sonucu', [
                    'product_id' => $productId,
                    'variation_id' => $variationId,
                    'expected_variant_stock' => $expectedVariantStock,
                    'actual_variant_stock' => $actualVariantStock,
                    'expected_total_stock' => $expectedTotalStock,
                    'actual_total_stock' => $actualTotalStock,
                    'variant_match' => ($expectedVariantStock === $actualVariantStock),
                    'total_match' => ($expectedTotalStock === $actualTotalStock)
                ]);

                if ($expectedVariantStock !== $actualVariantStock || $expectedTotalStock !== $actualTotalStock) {
                    Log::warning('Stok doğrulama başarısız', [
                        'product_id' => $productId,
                        'variation_id' => $variationId,
                        'expected_variant_stock' => $expectedVariantStock,
                        'actual_variant_stock' => $actualVariantStock,
                        'expected_total_stock' => $expectedTotalStock,
                        'actual_total_stock' => $actualTotalStock
                    ]);
                }
            } else {
                // Ana ürün stok doğrulama
                $expectedStock = $expectedData['stockQuantity'] ?? 0;
                $actualStock = $updatedProduct['stockQuantity'] ?? 0;

                Log::info('Ana ürün stok doğrulama sonucu', [
                    'product_id' => $productId,
                    'expected_stock' => $expectedStock,
                    'actual_stock' => $actualStock,
                    'match' => ($expectedStock === $actualStock)
                ]);

                if ($expectedStock !== $actualStock) {
                    Log::warning('Ana ürün stok doğrulama başarısız', [
                        'product_id' => $productId,
                        'expected_stock' => $expectedStock,
                        'actual_stock' => $actualStock
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Stok doğrulama hatası', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Update product stock (for refund restoration)
     */
    public function updateProductStock($productId, $quantity, $operation = 'add')
    {
        try {
            // Önce mevcut ürün bilgilerini al
            $product = $this->getProduct($productId);
            if (!$product) {
                throw new \Exception("Ürün bulunamadı: {$productId}");
            }

            $currentStock = $product['stockQuantity'] ?? 0;
            $newStock = $operation === 'add' ? $currentStock + $quantity : $currentStock - $quantity;

            if ($newStock < 0) {
                $newStock = 0;
            }

            $updateData = [
                'stockQuantity' => $newStock,
                'stockStatus' => $newStock > 0 ? 'inStock' : 'outOfStock'
            ];

            Log::info('Updating product stock for refund', [
                'product_id' => $productId,
                'current_stock' => $currentStock,
                'quantity' => $quantity,
                'operation' => $operation,
                'new_stock' => $newStock
            ]);

            return $this->updateProduct($productId, $updateData);

        } catch (\Exception $e) {
            Log::error('Product stock update error', [
                'product_id' => $productId,
                'quantity' => $quantity,
                'operation' => $operation,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Update variant stock (for refund restoration)
     */
    public function updateVariantStock($productId, $variantIdString, $variantData)
    {
        try {
            // Önce mevcut ürün bilgilerini al
            $product = $this->getProduct($productId);
            if (!$product) {
                throw new \Exception("Ürün bulunamadı: {$productId}");
            }

            // Varyant ID'sini parçala
            $parts = explode('_', $variantIdString);
            if (count($parts) !== 2) {
                throw new \Exception('Geçersiz varyant ID formatı: ' . $variantIdString);
            }

            $variationId = $parts[0];
            $selectionId = $parts[1];

            Log::info('Parsed variant ID for stock update', [
                'product_id' => $productId,
                'original_variant_id' => $variantIdString,
                'variation_id' => $variationId,
                'selection_id' => $selectionId
            ]);

            // Varyantı bul ve güncelle
            if (isset($product['variants'])) {
                foreach ($product['variants'] as &$variant) {
                    $variantVariationIds = $variant['variationId'] ?? [];
                    $variantSelectionIds = $variant['selectionId'] ?? [];

                    if (in_array($variationId, $variantVariationIds) && in_array($selectionId, $variantSelectionIds)) {
                        // Varyant verilerini güncelle
                        $variant['stockQuantity'] = $variantData['stockQuantity'] ?? $variant['stockQuantity'] ?? 0;
                        $variant['stockStatus'] = $variantData['stockStatus'] ?? $variant['stockStatus'] ?? 'outOfStock';

                        Log::info('Variant stock updated for refund', [
                            'product_id' => $productId,
                            'variation_id' => $variationId,
                            'selection_id' => $selectionId,
                            'new_stock' => $variant['stockQuantity'],
                            'new_status' => $variant['stockStatus']
                        ]);

                        // Ana ürünün toplam stok miktarını hesapla
                        $totalProductStock = 0;
                        $variantDetails = [];
                        $processedVariants = [];
                        foreach ($product['variants'] as $index => $variant) {
                            $variantStock = $variant['stockQuantity'] ?? 0;
                            $variantVariationId = implode(',', $variant['variationId'] ?? []);
                            $variantSelectionId = implode(',', $variant['selectionId'] ?? []);
                            $variantKey = $variantVariationId . '_' . $variantSelectionId;

                            if (in_array($variantKey, $processedVariants)) {
                                Log::warning('Tekrar eden varyant atlandı (refund)', [
                                    'product_id' => $productId,
                                    'variant_index' => $index,
                                    'variant_key' => $variantKey,
                                    'stock_quantity' => $variantStock
                                ]);
                                continue;
                            }

                            $processedVariants[] = $variantKey;
                            $totalProductStock += $variantStock;

                            // Debug için varyant detaylarını topla
                            $variantDetails[] = [
                                'index' => $index,
                                'variationId' => $variant['variationId'] ?? [],
                                'selectionId' => $variant['selectionId'] ?? [],
                                'stockQuantity' => $variantStock,
                                'stockStatus' => $variant['stockStatus'] ?? 'unknown',
                                'variant_key' => $variantKey
                            ];
                        }

                        // Varyantları stok güncellemesi için temizle (priceData ve diğer alanları kaldır)
                        $cleanedVariants = $this->cleanVariantsForUpdate($product['variants']);

                        // Hem varyantları hem de ana ürün stok bilgilerini güncelle
                        $updateData = [
                            'variants' => $cleanedVariants,
                            'stockQuantity' => $totalProductStock,
                            'stockStatus' => $totalProductStock > 0 ? 'inStock' : 'outOfStock'
                        ];

                        Log::info('Varyant stok güncellendi ve ana ürün toplam stok hesaplandı (refund)', [
                            'product_id' => $productId,
                            'variation_id' => $variationId,
                            'selection_id' => $selectionId,
                            'total_product_stock' => $totalProductStock,
                            'product_stock_status' => $totalProductStock > 0 ? 'inStock' : 'outOfStock',
                            'variant_details' => $variantDetails
                        ]);

                        return $this->updateProduct($productId, $updateData);
                    }
                }
            }

            throw new \Exception('Varyant bulunamadı: ' . $variantIdString);

        } catch (\Exception $e) {
            Log::error('Variant stock update error', [
                'product_id' => $productId,
                'variant_id_string' => $variantIdString,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function updateVariant($productId, $variationId, $variantData)
    {
        try {
            // Önce mevcut ürün bilgilerini al
            $product = $this->getProduct($productId);
            if (!$product) {
                throw new \Exception("Ürün bulunamadı: {$productId}");
            }

            // Varyant ID'sini parçala (format: variationId_selectionId)
            $parts = explode('_', $variationId);
            if (count($parts) !== 2) {
                throw new \Exception('Geçersiz varyant ID formatı: ' . $variationId);
            }

            $variationIdPart = $parts[0];
            $selectionIdPart = $parts[1];

            Log::info('Updating variant', [
                'product_id' => $productId,
                'original_variation_id' => $variationId,
                'variation_id_part' => $variationIdPart,
                'selection_id_part' => $selectionIdPart,
                'variant_data' => $variantData
            ]);

            // Varyantı bul ve güncelle
            if (isset($product['variants'])) {
                foreach ($product['variants'] as &$variant) {
                    $variantVariationIds = $variant['variationId'] ?? [];
                    $variantSelectionIds = $variant['selectionId'] ?? [];

                    // Hem variationId hem de selectionId eşleşmeli
                    if (in_array($variationIdPart, $variantVariationIds) && in_array($selectionIdPart, $variantSelectionIds)) {
                        // Varyant verilerini güncelle
                        $variant['stockQuantity'] = $variantData['stockQuantity'] ?? $variant['stockQuantity'] ?? 0;
                        $variant['stockStatus'] = $variantData['stockStatus'] ?? $variant['stockStatus'] ?? 'outOfStock';

                        Log::info('Variant updated', [
                            'product_id' => $productId,
                            'variation_id' => $variationId,
                            'new_stock' => $variant['stockQuantity'],
                            'new_status' => $variant['stockStatus']
                        ]);

                        // Ana ürünün toplam stok miktarını hesapla
                        $totalProductStock = 0;
                        $variantDetails = [];
                        $processedVariants = [];
                        foreach ($product['variants'] as $index => $variant) {
                            $variantStock = $variant['stockQuantity'] ?? 0;
                            $variantVariationId = implode(',', $variant['variationId'] ?? []);
                            $variantSelectionId = implode(',', $variant['selectionId'] ?? []);
                            $variantKey = $variantVariationId . '_' . $variantSelectionId;

                            // Eğer bu güncellenen varyantsa, yeni stok değerini kullan
                            if ($variantKey === $variationId) {
                                $variantStock = $variantData['stockQuantity'] ?? $variantStock;
                                Log::info('Güncellenen varyant için yeni stok değeri kullanılıyor', [
                                    'variant_key' => $variantKey,
                                    'variation_id' => $variationId,
                                    'old_stock' => $variant['stockQuantity'] ?? 0,
                                    'new_stock' => $variantStock
                                ]);
                            }

                            // Debug: Tüm varyantları logla
                            Log::info('Varyant kontrol ediliyor', [
                                'variant_key' => $variantKey,
                                'variation_id' => $variationId,
                                'is_match' => ($variantKey === $variationId),
                                'stock_quantity' => $variantStock
                            ]);

                            if (in_array($variantKey, $processedVariants)) {
                                Log::warning('Tekrar eden varyant atlandı (updateVariant)', [
                                    'product_id' => $productId,
                                    'variant_index' => $index,
                                    'variant_key' => $variantKey,
                                    'stock_quantity' => $variantStock
                                ]);
                                continue;
                            }

                            $processedVariants[] = $variantKey;
                            $totalProductStock += $variantStock;

                            // Debug için varyant detaylarını topla
                            $variantDetails[] = [
                                'index' => $index,
                                'variationId' => $variant['variationId'] ?? [],
                                'selectionId' => $variant['selectionId'] ?? [],
                                'stockQuantity' => $variantStock,
                                'stockStatus' => $variant['stockStatus'] ?? 'unknown',
                                'variant_key' => $variantKey,
                                'is_updated' => ($variantKey === $variationId)
                            ];
                        }

                        // Hem varyantları hem de ana ürün stok bilgilerini güncelle
                        // Duplicate selectionId'leri filtrele
                        $uniqueVariants = [];
                        foreach ($product['variants'] as $variant) {
                            $selectionId = $variant['selectionId'][0] ?? $variant['selectionId'];
                            $uniqueVariants[$selectionId] = $variant;
                        }

                        // Eğer güncellenen varyant uniqueVariants'ta yoksa, onu ekle
                        $updatedSelectionId = $selectionIdPart;
                        if (!isset($uniqueVariants[$updatedSelectionId])) {
                            $uniqueVariants[$updatedSelectionId] = [
                                'variationId' => [$variationIdPart],
                                'variationTitle' => ['BEDEN'],
                                'selectionId' => [$updatedSelectionId],
                                'selectionTitle' => ['S'], // Varsayılan olarak S, gerçek değer bilinmiyor
                                'stockStatus' => $variantData['stockStatus'] ?? 'inStock',
                                'stockQuantity' => $variantData['stockQuantity'] ?? 0
                            ];

                            Log::info('Güncellenen varyant uniqueVariants\'a eklendi', [
                                'selection_id' => $updatedSelectionId,
                                'stock_quantity' => $variantData['stockQuantity'] ?? 0,
                                'stock_status' => $variantData['stockStatus'] ?? 'inStock'
                            ]);
                        }

                        // Toplam hesaplamasına güncellenen varyantı da dahil et
                        $totalProductStock = 0;
                        foreach ($uniqueVariants as $selectionId => $variant) {
                            $variantStock = $variant['stockQuantity'] ?? 0;
                            $totalProductStock += $variantStock;

                            Log::info('Toplam hesaplamasına varyant eklendi', [
                                'selection_id' => $selectionId,
                                'stock_quantity' => $variantStock,
                                'running_total' => $totalProductStock
                            ]);
                        }

                        // Debug: API'ye gönderilecek varyantları logla
                        Log::info('API\'ye gönderilecek varyantlar', [
                            'product_id' => $productId,
                            'original_variants_count' => count($product['variants']),
                            'unique_variants_count' => count($uniqueVariants),
                            'unique_variants' => array_keys($uniqueVariants),
                            'all_variants' => array_map(function($v) {
                                return $v['selectionId'][0] ?? $v['selectionId'];
                            }, $product['variants'])
                        ]);

                        // Varyantları stok güncellemesi için temizle (priceData ve diğer alanları kaldır)
                        $cleanedVariants = $this->cleanVariantsForUpdate(array_values($uniqueVariants));

                        $updateData = [
                            'variants' => $cleanedVariants,
                            'stockQuantity' => $totalProductStock,
                            'stockStatus' => $totalProductStock > 0 ? 'inStock' : 'outOfStock'
                        ];

                        Log::info('Varyant güncellendi ve ana ürün toplam stok hesaplandı', [
                            'product_id' => $productId,
                            'variation_id' => $variationId,
                            'total_product_stock' => $totalProductStock,
                            'product_stock_status' => $totalProductStock > 0 ? 'inStock' : 'outOfStock',
                            'variant_details' => $variantDetails
                        ]);

                        return $this->updateProduct($productId, $updateData);
                    }
                }
            }

            throw new \Exception('Varyant bulunamadı: ' . $variationId);

        } catch (\Exception $e) {
            Log::error('Variant update error', [
                'product_id' => $productId,
                'variation_id' => $variationId,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Shopier API'den tüm siparişleri (tüm sayfaları) getirir
     * @param bool $skipCache true ise cache kullanılmaz (senkron için)
     */
    public function getAllOrders($dateFrom = null, $dateTo = null, $skipCache = false)
    {
        $allOrders = [];
        $page = 1;
        $limit = 50;

        do {
            $response = $this->getOrders($limit, $page, $dateFrom, $dateTo, $skipCache);
            $orders = $response['orders'] ?? [];
            $pagination = $response['pagination'] ?? [];
            $allOrders = array_merge($allOrders, $orders);
            $page++;
            $totalPages = $pagination['total_pages'] ?? 1;

            Log::info('Shopier API Pagination Progress', [
                'current_page' => $page - 1,
                'total_pages' => $totalPages,
                'orders_in_page' => count($orders),
                'total_orders_so_far' => count($allOrders)
            ]);
        } while ($page <= $totalPages);

        Log::info('Shopier API All Orders Fetched', [
            'total_orders' => count($allOrders),
            'total_pages' => $totalPages,
            'date_from' => $dateFrom,
            'date_to' => $dateTo
        ]);

        return $allOrders;
    }

    /**
     * Shopier API'den otomatik indirimleri listeler
     */
    public function getAutomaticDiscounts($limit = 50, $page = 1)
    {
        try {
            // Cache anahtarı oluştur
            $cacheKey = $this->getCacheKey('automatic_discounts', ['limit' => $limit, 'page' => $page]);

            // Cache'den veri kontrol et
            $cachedData = Cache::get($cacheKey);
            if ($cachedData) {
                Log::info('Shopier API Automatic Discounts Response (Cached)', [
                    'status' => 200,
                    'data_count' => is_array($cachedData['discounts'] ?? []) ? count($cachedData['discounts']) : 0,
                    'cached' => true,
                    'cache_key' => $cacheKey
                ]);
                return $cachedData;
            }

            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/discounts/automatic',
                'params' => ['limit' => $limit, 'page' => $page]
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/discounts/automatic', [
                'limit' => $limit,
                'page' => $page
            ]);

            if ($response->successful()) {
                $data = $response->json();

                // Pagination header'larını al
                $paginationHeaders = [
                    'current_page' => (int) $response->header('Shopier-Pagination-Page', $page),
                    'limit' => (int) $response->header('Shopier-Pagination-Limit', $limit),
                    'total_pages' => (int) $response->header('Shopier-Pagination-Total-Pages', 1),
                    'total_items' => (int) $response->header('Shopier-Pagination-Total-Items', 0)
                ];

                Log::info('Shopier API Automatic Discounts Response', [
                    'status' => $response->status(),
                    'data_count' => is_array($data) ? count($data) : 0,
                    'pagination' => $paginationHeaders
                ]);

                $discounts = [];
                if (is_array($data) && isset($data['data'])) {
                    $discounts = $data['data'] ?? [];
                } else {
                    $discounts = is_array($data) ? $data : [];
                }

                $result = [
                    'discounts' => $discounts,
                    'pagination' => $paginationHeaders
                ];

                // Veriyi cache'e kaydet
                Cache::put($cacheKey, $result, $this->getCacheDuration('discounts') * 60);

                return $result;
            } else {
                Log::error('Shopier API Automatic Discounts Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return [
                    'discounts' => [],
                    'pagination' => [
                        'current_page' => $page,
                        'limit' => $limit,
                        'total_pages' => 1,
                        'total_items' => 0
                    ]
                ];
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Automatic Discounts Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return [
                'discounts' => [],
                'pagination' => [
                    'current_page' => $page,
                    'limit' => $limit,
                    'total_pages' => 1,
                    'total_items' => 0
                ]
            ];
        }
    }

    /**
     * Shopier API'den tek bir otomatik indirim getirir
     */
    public function getAutomaticDiscount($id)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'GET',
                'url' => $this->baseUrl . '/discounts/automatic/' . $id
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->get($this->baseUrl . '/discounts/automatic/' . $id);

            if ($response->successful()) {
                $data = $response->json();
                Log::info('Shopier API Automatic Discount Response', [
                    'status' => $response->status(),
                    'discount_id' => $id
                ]);
                return $data;
            } else {
                Log::error('Shopier API Automatic Discount Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'discount_id' => $id
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Automatic Discount Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'discount_id' => $id
            ]);
            return null;
        }
    }

    /**
     * Shopier API'de yeni otomatik indirim oluşturur
     */
    public function createAutomaticDiscount($data)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'POST',
                'url' => $this->baseUrl . '/discounts/automatic',
                'data' => $data
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/discounts/automatic', $data);

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Shopier API Automatic Discount Created', [
                    'status' => $response->status(),
                    'discount_id' => $result['id'] ?? null
                ]);
                return $result;
            } else {
                Log::error('Shopier API Automatic Discount Creation Error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                // API'den gelen hata mesajını parse et
                $errorBody = $response->body();
                $errorMessage = 'İndirim oluşturulurken bir hata oluştu.';

                try {
                    $errorData = json_decode($errorBody, true);
                    if ($errorData && isset($errorData['message'])) {
                        $errorMessage = $errorData['message'];
                    } elseif ($errorData && isset($errorData['error'])) {
                        $errorMessage = $errorData['error'];
                    } elseif (is_string($errorBody) && !empty($errorBody)) {
                        $errorMessage = $errorBody;
                    }
                } catch (\Exception $e) {
                    // JSON parse hatası durumunda raw body'yi kullan
                    if (!empty($errorBody)) {
                        $errorMessage = $errorBody;
                    }
                }

                $this->lastError = $errorMessage;
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Automatic Discount Creation Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Shopier API'de otomatik indirim günceller
     */
    public function updateAutomaticDiscount($id, $data)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'PUT',
                'url' => $this->baseUrl . '/discounts/automatic/' . $id,
                'data' => $data
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->put($this->baseUrl . '/discounts/automatic/' . $id, $data);

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Shopier API Automatic Discount Updated', [
                    'status' => $response->status(),
                    'discount_id' => $id
                ]);
                return $result;
            } else {
                Log::error('Shopier API Automatic Discount Update Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'discount_id' => $id
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Automatic Discount Update Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'discount_id' => $id
            ]);
            return null;
        }
    }

    /**
     * Shopier API'den otomatik indirim siler
     */
    public function deleteAutomaticDiscount($id)
    {
        try {
            Log::info('Shopier API Request', [
                'method' => 'DELETE',
                'url' => $this->baseUrl . '/discounts/automatic/' . $id
            ]);

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->bearerToken,
                'Accept' => 'application/json',
            ])->delete($this->baseUrl . '/discounts/automatic/' . $id);

            if ($response->successful()) {
                Log::info('Shopier API Automatic Discount Deleted', [
                    'status' => $response->status(),
                    'discount_id' => $id
                ]);
                return true;
            } else {
                Log::error('Shopier API Automatic Discount Delete Error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'discount_id' => $id
                ]);
                return false;
            }
        } catch (\Exception $e) {
            Log::error('Shopier API Automatic Discount Delete Exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'discount_id' => $id
            ]);
            return false;
        }
    }

    /**
     * Update variant stock specifically for refund operations (add stock)
     * This method is separate from regular stock updates to avoid conflicts
     */
    public function updateVariantStockForRefund($productId, $variantId, $refundQuantity)
    {
                    Log::info('Starting updateVariantStockForRefund', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'refund_quantity' => $refundQuantity
            ]);

            // Rate limiting kaldırıldı - gereksiz gecikme

        try {
            // 1. API'den ürünün güncel halini çek
            $product = $this->getProduct($productId);
            if (!$product) {
                throw new \Exception("Ürün bulunamadı: {$productId}");
            }

            // 2. variant_id'den selectionId'yi çıkar (cc021ce05329c334)
            $parts = explode('_', $variantId);
            if (count($parts) !== 2) {
                throw new \Exception('Geçersiz varyant ID formatı: ' . $variantId);
            }
            $selectionId = $parts[1]; // cc021ce05329c334

            Log::info('Parsed variant ID', [
                'variant_id' => $variantId,
                'selection_id' => $selectionId
            ]);

            // 3. Mevcut toplam stok
            $currentTotalStock = $product['stockQuantity'] ?? 0;

            Log::info('Current total stock', ['total_stock' => $currentTotalStock]);

            // 4. Varyantları güncelle
            $updatedVariants = [];
            $variantUpdated = false;

            if (isset($product['variants'])) {
                // Varyantları filtrele ve güncelle
                $updatedVariants = array_map(function($variant) use ($selectionId, $refundQuantity, &$variantUpdated) {
                    $variantSelectionId = is_array($variant['selectionId']) ? $variant['selectionId'][0] : $variant['selectionId'];

                    if ($variantSelectionId === $selectionId) {
                        $oldStock = $variant['stockQuantity'] ?? 0;
                        $newStock = $oldStock + $refundQuantity; // Mevcut stok + iade miktarı

                        Log::info('Updating variant stock', [
                            'selection_id' => $selectionId,
                            'old_stock' => $oldStock,
                            'refund_quantity' => $refundQuantity,
                            'new_stock' => $newStock
                        ]);

                        $variant['stockQuantity'] = $newStock;
                        $variant['stockStatus'] = $newStock > 0 ? 'inStock' : 'outOfStock';
                        $variantUpdated = true;
                    }

                    return $variant;
                }, $product['variants']);
            }

            // 5. Eğer varyant bulunamadıysa, yeni ekle
            if (!$variantUpdated) {
                Log::warning('Variant not found, creating new variant', ['selection_id' => $selectionId]);

                $newVariant = [
                    'variationId' => [$parts[0]], // variationId
                    'selectionId' => [$selectionId],
                    'stockQuantity' => $refundQuantity,
                    'stockStatus' => $refundQuantity > 0 ? 'inStock' : 'outOfStock'
                ];
                $updatedVariants[] = $newVariant;
            }

            // 6. Yeni toplam stok hesapla - sadece varyant stokları toplamı
            $newTotalStock = 0;
            foreach ($updatedVariants as $variant) {
                $newTotalStock += $variant['stockQuantity'] ?? 0;
            }

            Log::info('Calculating new total stock from variants', [
                'old_total' => $currentTotalStock,
                'new_total' => $newTotalStock,
                'variants_count' => count($updatedVariants)
            ]);

            // 7. Varyantları stok güncellemesi için temizle (priceData ve diğer alanları kaldır)
            $cleanedVariants = $this->cleanVariantsForUpdate($updatedVariants);

            // 8. API'ye gönder
            $payload = [
                'variants' => $cleanedVariants,
                'stockQuantity' => $newTotalStock,
                'stockStatus' => $newTotalStock > 0 ? 'inStock' : 'outOfStock'
            ];

            Log::info('Sending PUT request to Shopier API', [
                'url' => "/v1/products/{$productId}",
                'product_id' => $productId,
                'payload' => $payload,
                'headers' => $this->client->getConfig('headers')
            ]);

            // JSON encoding kontrolü
            $jsonPayload = json_encode($payload, JSON_PRETTY_PRINT);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('JSON encoding error: ' . json_last_error_msg());
            }

            Log::info('JSON payload for API request', [
                'product_id' => $productId,
                'json_payload' => $jsonPayload,
                'json_error' => json_last_error_msg()
            ]);

            // Guzzle client ile deneyelim
            $response = $this->client->put("/v1/products/{$productId}", [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ]
            ]);

            // Eğer başarısız olursa Laravel HTTP client ile deneyelim
            if ($response->getStatusCode() >= 400) {
                Log::warning('Guzzle client failed, trying Laravel HTTP client', [
                    'product_id' => $productId,
                    'status_code' => $response->getStatusCode()
                ]);

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->bearerToken,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
                ])->put($this->baseUrl . '/products/' . $productId, $payload);
            }

            $responseBody = $response->getBody()->getContents();
            $responseStatusCode = $response->getStatusCode();

            // JSON decode kontrolü
            $responseData = null;
            $jsonError = null;
            try {
                $responseData = json_decode($responseBody, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $jsonError = json_last_error_msg();
                }
            } catch (\Exception $e) {
                $jsonError = $e->getMessage();
            }

            Log::info('Received response from Shopier API', [
                'product_id' => $productId,
                'status_code' => $responseStatusCode,
                'response_body' => $responseBody,
                'response_data' => $responseData,
                'json_error' => $jsonError,
                'response_headers' => $response->getHeaders(),
                'payload_sent' => $payload,
                'variant_updated' => $variantUpdated,
                'updated_variants_count' => count($updatedVariants)
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                Log::info('Refund variant stock update successful', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'refund_quantity' => $refundQuantity,
                    'total_stock' => $newTotalStock,
                    'status_code' => $response->getStatusCode()
                ]);

                // API güncellemesinin tamamlanmasını bekle
                sleep(2);

                // Güncellenmiş ürünü tekrar kontrol et
                $updatedProduct = $this->getProduct($productId);
                if ($updatedProduct) {
                    $actualStock = $updatedProduct['stockQuantity'] ?? 0;
                    $actualVariants = $updatedProduct['variants'] ?? [];

                    // Varyant stok kontrolü
                    $actualVariantStock = 0;
                    foreach ($actualVariants as $variant) {
                        $variantSelectionId = is_array($variant['selectionId']) ? $variant['selectionId'][0] : $variant['selectionId'];
                        if ($variantSelectionId === $selectionId) {
                            $actualVariantStock = $variant['stockQuantity'] ?? 0;
                            break;
                        }
                    }

                    Log::info('Stock update verification', [
                        'product_id' => $productId,
                        'expected_total_stock' => $newTotalStock,
                        'actual_total_stock' => $actualStock,
                        'expected_variant_stock' => $refundQuantity,
                        'actual_variant_stock' => $actualVariantStock,
                        'stock_match' => ($actualStock === $newTotalStock && $actualVariantStock === ($oldStock + $refundQuantity))
                    ]);
                }

                return true;
            } else {
                Log::error('Refund variant stock update failed', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'response_status' => $response->getStatusCode(),
                    'response_body' => $response->getBody()->getContents(),
                    'request_url' => "/v1/products/{$productId}"
                ]);
                throw new \Exception('API yanıtı başarısız: ' . $response->getStatusCode());
            }
        } catch (\Exception $e) {
            Log::error('Error in updateVariantStockForRefund', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Update variant stock specifically for refund reversal operations (subtract stock)
     * This method is separate from regular stock updates to avoid conflicts
     */
    public function updateVariantStockForRefundReversal($productId, $variantId, $refundQuantity)
    {
        Log::info('Starting updateVariantStockForRefundReversal', [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'refund_quantity' => $refundQuantity
        ]);

        try {
            // 1. API'den ürünün güncel halini çek
            $product = $this->getProduct($productId);
            if (!$product) {
                throw new \Exception("Ürün bulunamadı: {$productId}");
            }

            // 2. variant_id'den selectionId'yi çıkar
            $parts = explode('_', $variantId);
            if (count($parts) !== 2) {
                throw new \Exception('Geçersiz varyant ID formatı: ' . $variantId);
            }
            $selectionId = $parts[1];

            Log::info('Parsed variant ID for reversal', [
                'variant_id' => $variantId,
                'selection_id' => $selectionId
            ]);

            // 3. Mevcut toplam stok
            $currentTotalStock = $product['stockQuantity'] ?? 0;

            Log::info('Current total stock for reversal', ['total_stock' => $currentTotalStock]);

            // 4. Varyantları güncelle
            $updatedVariants = [];
            $variantUpdated = false;

            if (isset($product['variants'])) {
                // Varyantları filtrele ve güncelle
                $updatedVariants = array_map(function($variant) use ($selectionId, $refundQuantity, &$variantUpdated) {
                    $variantSelectionId = is_array($variant['selectionId']) ? $variant['selectionId'][0] : $variant['selectionId'];

                    if ($variantSelectionId === $selectionId) {
                        $oldStock = $variant['stockQuantity'] ?? 0;
                        $newStock = max(0, $oldStock - $refundQuantity); // Mevcut stok - iade miktarı

                        Log::info('Updating variant stock for reversal', [
                            'selection_id' => $selectionId,
                            'old_stock' => $oldStock,
                            'refund_quantity' => $refundQuantity,
                            'new_stock' => $newStock
                        ]);

                        $variant['stockQuantity'] = $newStock;
                        $variant['stockStatus'] = $newStock > 0 ? 'inStock' : 'outOfStock';
                        $variantUpdated = true;
                    }

                    return $variant;
                }, $product['variants']);
            }

            // 5. Eğer varyant bulunamadıysa, hata ver
            if (!$variantUpdated) {
                throw new \Exception('Varyant bulunamadı: ' . $selectionId);
            }

            // 6. Yeni toplam stok hesapla - sadece varyant stokları toplamı
            $newTotalStock = 0;
            foreach ($updatedVariants as $variant) {
                $newTotalStock += $variant['stockQuantity'] ?? 0;
            }

            Log::info('Calculating new total stock from variants for reversal', [
                'old_total' => $currentTotalStock,
                'new_total' => $newTotalStock,
                'variants_count' => count($updatedVariants)
            ]);

            // 7. Varyantları stok güncellemesi için temizle (priceData ve diğer alanları kaldır)
            $cleanedVariants = $this->cleanVariantsForUpdate($updatedVariants);

            // 8. API'ye gönder
            $payload = [
                'variants' => $cleanedVariants,
                'stockQuantity' => $newTotalStock,
                'stockStatus' => $newTotalStock > 0 ? 'inStock' : 'outOfStock'
            ];

            Log::info('Sending PUT request to Shopier API for reversal', [
                'url' => "/v1/products/{$productId}",
                'product_id' => $productId,
                'payload' => $payload,
                'headers' => $this->client->getConfig('headers')
            ]);

            // Guzzle client ile deneyelim
            $response = $this->client->put("/v1/products/{$productId}", [
                'json' => $payload,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ]
            ]);

            // Eğer başarısız olursa Laravel HTTP client ile deneyelim
            if ($response->getStatusCode() >= 400) {


                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->bearerToken,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])->put($this->baseUrl . '/products/' . $productId, $payload);
            }

            $responseBody = $response->getBody()->getContents();
            $responseStatusCode = $response->getStatusCode();

            // JSON decode kontrolü
            $responseData = null;
            $jsonError = null;
            try {
                $responseData = json_decode($responseBody, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $jsonError = json_last_error_msg();
                }
            } catch (\Exception $e) {
                $jsonError = $e->getMessage();
            }

            Log::info('Received response from Shopier API for reversal', [
                'product_id' => $productId,
                'status_code' => $responseStatusCode,
                'response_body' => $responseBody,
                'response_data' => $responseData,
                'json_error' => $jsonError,
                'response_headers' => $response->getHeaders(),
                'payload_sent' => $payload,
                'variant_updated' => $variantUpdated,
                'updated_variants_count' => count($updatedVariants)
            ]);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                Log::info('Refund variant stock reversal successful', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'refund_quantity' => $refundQuantity,
                    'total_stock' => $newTotalStock,
                    'status_code' => $response->getStatusCode()
                ]);

                return true;
            } else {
                Log::error('Refund variant stock reversal failed', [
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'response_status' => $response->getStatusCode(),
                    'response_body' => $response->getBody()->getContents(),
                    'request_url' => "/v1/products/{$productId}"
                ]);
                throw new \Exception('API yanıtı başarısız: ' . $response->getStatusCode());
            }
        } catch (\Exception $e) {
            Log::error('Error in updateVariantStockForRefundReversal', [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
}
