<?php

namespace App\Http\Controllers;

use App\Services\ShopierService;
use App\Models\Barcode;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ProductController extends Controller
{
    protected $shopierService;

    public function __construct(ShopierService $shopierService)
    {
        $this->shopierService = $shopierService;
    }

    public function index(Request $request)
    {
        $currentPage = $request->input('page', 1);
        $perPage = 25;

        // Filtreleme parametreleri
        $barcodeFilter = $request->input('barcode');
        $stockStatus = $request->input('stock_status');
        $categoryFilter = $request->input('category');
        $productName = $request->input('product_name');
        $minPrice = $request->input('min_price');
        $maxPrice = $request->input('max_price');

        // Barcodes tablosundan ürünleri çek
        $barcodesQuery = Barcode::query();

        if ($barcodeFilter) {
            $barcodesQuery->where('barcode', 'like', '%' . $barcodeFilter . '%');
        }
        if ($stockStatus) {
            $barcodesQuery->where('stock_status', $stockStatus);
        }
        if ($categoryFilter) {
            $barcodesQuery->where('category_id', $categoryFilter);
        }
        if ($productName) {
            $barcodesQuery->where('product_name', 'like', '%' . $productName . '%');
        }
        if ($minPrice) {
            $barcodesQuery->where('discounted_price', '>=', $minPrice);
        }
        if ($maxPrice) {
            $barcodesQuery->where('discounted_price', '<=', $maxPrice);
        }

        $barcodes = $barcodesQuery->orderBy('shopier_created_at', 'desc')->paginate($perPage, ['*'], 'page', $currentPage);

        // Filtreleme parametrelerini pagination'a ekle
        $barcodes->appends($request->query());

        // Kategorileri Shopier API'den çek (limit 50)
        $categories = $this->shopierService->getCategories(50);

        // Her ürün için canlı stok bilgilerini al
        $productsWithLiveData = [];
        foreach ($barcodes as $barcode) {
            try {
                // API'den güncel ürün bilgilerini al
                $productData = $this->shopierService->getProduct($barcode->product_id);
                
                if ($productData) {
                    $stockStatus = $productData['stockStatus'] ?? 'outOfStock';
                    $stockQuantity = $productData['stockQuantity'] ?? 0;
                    $price = $productData['priceData']['price'] ?? 0;
                    $discountedPrice = $productData['priceData']['discountedPrice'] ?? 0;
                    
                    // Varyant ürün ise varyant bilgilerini al
                    if ($barcode->product_type === 'variant' && $barcode->variation_id) {
                        $variationParts = explode('_', $barcode->variation_id);
                        if (count($variationParts) === 2 && !empty($productData['variants'])) {
                            $variantFound = false;
                            foreach ($productData['variants'] as $variant) {
                                $variantVariationId = $variant['variationId'][0] ?? $variant['variationId'];
                                $variantSelectionId = $variant['selectionId'][0] ?? $variant['selectionId'];
                                
                                if ($variantVariationId === $variationParts[0] && $variantSelectionId === $variationParts[1]) {
                                    $stockStatus = $variant['stockStatus'] ?? 'outOfStock';
                                    $stockQuantity = $variant['stockQuantity'] ?? 0;
                                    $price = $variant['priceData']['price'] ?? $price;
                                    $discountedPrice = $variant['priceData']['discountedPrice'] ?? $discountedPrice;
                                    $variantFound = true;
                                    break;
                                }
                            }
                            
                            // Eğer varyant bulunamadıysa stok bilgilerini 0 yap
                            if (!$variantFound) {
                                $stockStatus = 'outOfStock';
                                $stockQuantity = 0;
                            }
                        } else {
                            // Varyant ID formatı hatalıysa stok bilgilerini 0 yap
                            $stockStatus = 'outOfStock';
                            $stockQuantity = 0;
                        }
                    }
                    
                    $productsWithLiveData[] = [
                        'barcode' => $barcode,
                        'live_stock_status' => $stockStatus,
                        'live_stock_quantity' => $stockQuantity,
                        'live_price' => $price,
                        'live_discounted_price' => $discountedPrice,
                    ];
                } else {
                    // API'den veri alınamadıysa veritabanındaki verileri kullan
                    $productsWithLiveData[] = [
                        'barcode' => $barcode,
                        'live_stock_status' => $barcode->stock_status,
                        'live_stock_quantity' => 0,
                        'live_price' => $barcode->price,
                        'live_discounted_price' => $barcode->discounted_price,
                    ];
                }
            } catch (\Exception $e) {
                // API hatası durumunda veritabanındaki verileri kullan
                $productsWithLiveData[] = [
                    'barcode' => $barcode,
                    'live_stock_status' => $barcode->stock_status,
                    'live_stock_quantity' => 0,
                    'live_price' => $barcode->price,
                    'live_discounted_price' => $barcode->discounted_price,
                ];
            }
        }

        return view('products.index', [
            'productsWithBarcode' => $productsWithLiveData,
            'pagination' => $barcodes,
            'categories' => $categories,
        ]);
    }

    public function withoutBarcode(Request $request)
    {
        // Cache anahtarı oluştur
        $cacheKey = "products_without_barcode";
        
        // Cache'den kontrol et
        if (Cache::has($cacheKey)) {
            $cachedData = Cache::get($cacheKey);
            return view('products.without-barcode', [
                'productsWithoutBarcode' => $cachedData['products']
            ]);
        }
        
        $productsWithoutBarcode = [];
        $page = 1;
        $limit = 50; // Daha fazla ürün al
        $totalScanned = 0;

        do {
            $apiResponse = $this->shopierService->getProducts($limit, $page);
            $productsFromApi = $apiResponse['products'] ?? [];
            $paginationData = $apiResponse['pagination'] ?? [];
            
            if (empty($productsFromApi)) {
                break;
            }

            $totalScanned += count($productsFromApi);

            foreach ($productsFromApi as $product) {
                if (!isset($product['id'])) continue;

                $productId = $product['id'];

                if (empty($product['variants'])) {
                    $barcode = Barcode::where('product_id', $productId)->where('product_type', 'product')->value('barcode');
                    if (!$barcode) {
                        $productsWithoutBarcode[] = [
                            'type' => 'product',
                            'product' => $product,
                            'variant' => null,
                            'barcode' => null,
                        ];
                    }
                } else {
                    foreach ($product['variants'] as $variant) {
                        $variationId = $variant['variationId'][0] ?? null;
                        $selectionId = $variant['selectionId'][0] ?? null;
                        $variationKey = $variationId && $selectionId ? $variationId . '_' . $selectionId : null;
                        $variantBarcode = Barcode::where('product_id', $productId)
                            ->where('product_type', 'variant')
                            ->where('variation_id', $variationKey)
                            ->value('barcode');
                        
                        if (!$variantBarcode) {
                            $productsWithoutBarcode[] = [
                                'type' => 'variant',
                                'product' => $product,
                                'variant' => $variant,
                                'variation_key' => $variationKey,
                                'barcode' => null,
                            ];
                        }
                    }
                }
            }

            $page++;
            $totalPages = $paginationData['total_pages'] ?? 1;

            // Rate limiting için bekleme
            usleep(100000); // 100ms bekle

        } while ($page <= $totalPages);

        // Cache'e kaydet (10 dakika)
        Cache::put($cacheKey, [
            'products' => $productsWithoutBarcode
        ], 600);

        return view('products.without-barcode', compact('productsWithoutBarcode'));
    }

    public function create()
    {
        $categories = $this->shopierService->getCategories();
        $suppliers = Supplier::orderBy('name')->get();
        return view('products.create', compact('categories', 'suppliers'));
    }

    public function show($barcode)
    {
        // Önce barcode'u veritabanında ara
        $barcodeRecord = Barcode::where('barcode', $barcode)->first();
        
        if (!$barcodeRecord) {
            return redirect()->route('products.index')->with('error', 'Barcode bulunamadı!');
        }

        // Shopier API'den ürün bilgilerini al
        $product = $this->shopierService->getProduct($barcodeRecord->product_id);
        
        if (!$product) {
            return redirect()->route('products.index')->with('error', 'Ürün bulunamadı!');
        }

        // Barcode tablosundaki description'ı kullan, API'den gelen boş ise
        if (empty($product['description']) && !empty($barcodeRecord->description)) {
            $product['description'] = $barcodeRecord->description;
        }

        // Barcode bilgilerini al
        $barcode = $barcodeRecord;

        // Varyant bilgilerini hazırla
        $variantBarcodes = collect();
        $selectedVariant = null;

        if ($barcodeRecord->product_type === 'variant') {
            // Varyant ürünü - seçili varyantı bul
            $variationParts = explode('_', $barcodeRecord->variation_id);
            if (count($variationParts) === 2) {
                $variationId = $variationParts[0];
                $selectionId = $variationParts[1];
                
                // Varyantları kontrol et
                if (!empty($product['variants'])) {
                    foreach ($product['variants'] as $variant) {
                        $variantVariationId = $variant['variationId'][0] ?? $variant['variationId'];
                        $variantSelectionId = $variant['selectionId'][0] ?? $variant['selectionId'];
                        
                        if ($variantVariationId === $variationId && $variantSelectionId === $selectionId) {
                            $selectedVariant = $variant;
                            break;
                        }
                    }
                }
            }
        }

        return view('products.show', compact('product', 'barcode', 'variantBarcodes', 'selectedVariant'));
    }

    public function store(Request $request)
    {
        try {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|in:true,false',
            'discountedPrice' => 'nullable|numeric|min:0',
            'currency' => 'required|in:TRY,USD,EUR',
            'type' => 'required|in:physical,digital',
            'hasVariants' => 'required|in:yes,no',
            'shippingPayer' => 'required|in:sellerPays,buyerPays',
            'categoryIds' => 'required|array|min:1',
            'categoryIds.*' => 'required|string',
            'placementScore' => 'required|integer|min:0',
            'media' => 'nullable|array',
            'media.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:30720', // Max 30MB
            'customListing' => 'required|boolean',
            'customNote' => 'nullable|string|max:500',
            'dispatchDuration' => 'required|integer|min:1',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'shipping_cost' => 'nullable|numeric|min:0',
            'shippingPrice' => 'nullable|numeric|min:0',
            'options' => 'nullable|array',
            'options.*.title' => 'required_with:options|string|max:255',
            'options.*.price' => 'required_with:options|numeric|min:0',
        ]);

            // İndirim validasyonu
            if ($request->discount === 'true') {
                if (empty($request->discountedPrice)) {
                    return back()->withErrors(['discountedPrice' => 'İndirimli fiyat gereklidir.'])->withInput();
                }
                
                if ($request->discountedPrice >= $request->price) {
                    return back()->withErrors(['discountedPrice' => 'İndirimli fiyat normal fiyattan düşük olmalıdır.'])->withInput();
                }
            }

            Log::info('Ürün oluşturma başladı', ['title' => $request->title]);

            // Resimleri işle ve URL'leri al
            $mediaUrls = [];
            if ($request->hasFile('media') && count($request->file('media')) > 0) {
                Log::info('Resim dosyaları bulundu', ['count' => count($request->file('media'))]);
                
                $manager = new ImageManager(new Driver());
                foreach ($request->file('media') as $index => $file) {
                    try {
                        // Dosya yükleme hatası kontrolü
                        if ($file->getError() !== UPLOAD_ERR_OK) {
                            $errorMessage = $this->getUploadErrorMessage($file->getError());
                            Log::error('Dosya yükleme hatası', ['index' => $index, 'error' => $errorMessage]);
                            return back()->with('error', 'Resim yüklenirken hata: ' . $errorMessage)->withInput();
                        }
                        
                        $filename = uniqid('product_', true) . '.' . $file->getClientOriginalExtension();
                        Log::info('Resim işleniyor', ['index' => $index, 'filename' => $filename]);
                        
                        // Resmi işle: yeniden boyutlandır ve sıkıştır
                        $image = $manager->read($file);
                        $image->scaleDown(width: 1024); // Genişliği 1024px'e düşür, oranı koru
                        $encodedImage = $image->toWebp(75); // %75 kalitede WebP formatına çevir

                        $path = 'products/' . $filename;
                        Storage::disk('public')->put($path, (string) $encodedImage);
                        
                        $mediaUrls[] = Storage::url($path);
                        Log::info('Resim başarıyla kaydedildi', ['path' => $path]);
                    } catch (\Exception $e) {
                        Log::error('Resim işleme hatası', ['index' => $index, 'error' => $e->getMessage()]);
                        return back()->with('error', 'Resim işlenirken hata oluştu: ' . $e->getMessage())->withInput();
                    }
                }
              
            } else {
                Log::warning('Hiç resim dosyası yüklenmedi');
                return back()->with('error', 'En az bir resim yüklemelisiniz.')->withInput();
            }
            
            Log::info('Resim işleme tamamlandı', ['count' => count($mediaUrls)]);

        // Varyant varsa stockStatus'u belirle, yoksa outOfStock yap
        $stockStatus = $request->hasVariants === 'yes' ? 'inStock' : 'outOfStock';

        // Kategorileri doğru formatta hazırla
        $categories = [];
        foreach ($request->categoryIds as $categoryId) {
            $categories[] = [
                'categoryId' => $categoryId
            ];
        }

        $data = [
            'title' => $request->title,
            'description' => $request->description ?: 'Ürün açıklaması', // Boş ise default değer
            'priceData' => [
                'price' => $request->price,
                'currency' => $request->currency,
                'discount' => $request->discount === 'true',
                'discountedPrice' => $request->discount === 'true' ? $request->discountedPrice : null,
                'shippingPrice' => $request->shippingPrice ?? 0,
            ],
            'type' => $request->type,
            'stockQuantity' => 0, // Direkt 0 gönder
            'stockStatus' => $stockStatus,
            'shippingPayer' => $request->shippingPayer,
            'categories' => $categories,
            'placementScore' => $request->placementScore,
            'customListing' => (bool) $request->customListing,
            'customNote' => $request->customNote ?: '', // Boş ise boş string
            'dispatchDuration' => $request->dispatchDuration,
            'media' => []
        ];

        // İndirim yoksa discountedPrice anahtarını priceData'dan kaldır
        if ($request->discount !== 'true') {
            unset($data['priceData']['discountedPrice']);
        }
        // customNote boşsa anahtarı tamamen kaldır
        if (empty($request->customNote)) {
            unset($data['customNote']);
        }

        // Options alanlarını ekle
        if ($request->has('options') && is_array($request->options)) {
            $data['options'] = [];
            foreach ($request->options as $option) {
                if (!empty($option['title']) && isset($option['price'])) {
                    $data['options'][] = [
                        'optionId' => 'opt_' . uniqid(), // Rastgele optionId oluştur
                        'title' => $option['title'],
                        'price' => $option['price']
                    ];
                }
            }
        }

        // Media alanlarını ekle
            foreach ($mediaUrls as $index => $mediaUrl) {
                $data['media'][] = [
                    'type' => 'image',
                    'url' => url($mediaUrl), // Tam URL oluştur düzelt
                    'placement' => $index + 1
                ];
            }

            Log::info('Shopier API\'ye gönderilecek veri hazırlandı', ['media_count' => count($data['media'])]);

        $result = $this->shopierService->createProduct($data);

        if ($result) {
                Log::info('Ürün başarıyla oluşturuldu', ['product_id' => $result['id']]);
                
            // Eğer varyant yoksa barcode oluştur
            if ($request->hasVariants === 'no') {
                // Shopier API'den dönen ürünü kullanarak barcode kaydı oluştur
                $productData = $result;
                \App\Models\Barcode::create([
                    'product_id' => $productData['id'],
                    'product_type' => 'product',
                    'variation_id' => null,
                    'barcode' => \App\Models\Barcode::generateUniqueBarcode(),
                    'supplier_id' => $request->supplier_id,
                    'shipping_cost' => $request->shipping_cost,
                    'purchase_price' => $request->purchasePrice ?: null,
                    'product_name' => $productData['title'] ?? null,
                    'category_id' => $productData['categories'][0]['id'] ?? null,
                    'category_name' => $productData['categories'][0]['title'] ?? null,
                    'price' => $productData['priceData']['price'] ?? null,
                    'discounted_price' => $productData['priceData']['discountedPrice'] ?? null,
                    'stock_status' => $productData['stockStatus'] ?? 'outOfStock',
                    'image_url' => $productData['media'][0]['url'] ?? null,
                    'description' => $productData['description'] ?? null,
                    'sku' => $productData['sku'] ?? null,
                    'shopier_created_at' => isset($productData['dateCreated']) ? \Carbon\Carbon::parse($productData['dateCreated']) : null,
                ]);
                Log::info('Barkod oluşturuldu', ['product_id' => $result['id']]);
            }
            return redirect()->route('shopier.products.grouped')->with('success', 'Ürün başarıyla oluşturuldu!');
         
        } else {
                Log::error('Shopier API\'den hata döndü');
                return back()->with('error', 'Ürün oluşturulurken bir hata oluştu!')->withInput();
            }
        } catch (\Exception $e) {
            Log::error('Ürün oluşturma sırasında beklenmeyen hata', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Beklenmeyen bir hata oluştu: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($barcode)
    {
        // Barcode'dan ürün bilgilerini al
        $barcodeRecord = Barcode::where('barcode', $barcode)->first();
        
        if (!$barcodeRecord) {
            return redirect()->route('products.index')->with('error', 'Barkod bulunamadı!');
        }

        $product = $this->shopierService->getProduct($barcodeRecord->product_id);
        
        if (!$product) {
            return redirect()->route('products.index')->with('error', 'Ürün bulunamadı!');
        }

        $categories = $this->shopierService->getCategories();
        $suppliers = Supplier::orderBy('name')->get();
        
        // Varyant bilgilerini hazırla
        $selectedVariant = null;
        $variants = [];
        $variantStockQuantity = 0;
        
        if (!empty($product['variants'])) {
            foreach ($product['variants'] as $variant) {
                $variationId = $variant['variationId'][0] ?? null;
                $selectionId = $variant['selectionId'][0] ?? null;
                $variantKey = $variationId && $selectionId ? $variationId . '_' . $selectionId : null;
                
                $variants[] = [
                    'key' => $variantKey,
                    'title' => ($variant['variationTitle'][0] ?? '') . ': ' . ($variant['selectionTitle'][0] ?? ''),
                    'stockQuantity' => $variant['stockQuantity'] ?? 0,
                    'stockStatus' => $variant['stockStatus'] ?? 'outOfStock',
                    'variant' => $variant
                ];
                
                // Eğer bu varyant barcodeRecord'a ait ise stok miktarını al
                if ($barcodeRecord->product_type === 'variant' && $barcodeRecord->variation_id === $variantKey) {
                    $variantStockQuantity = $variant['stockQuantity'] ?? 0;
                }
            }
        }
        
        return view('products.edit', compact('product', 'categories', 'suppliers', 'barcodeRecord', 'variants', 'selectedVariant', 'variantStockQuantity'));
    }

    public function update(Request $request, $barcode)
    {
        // Barcode'dan ürün bilgilerini al
        $barcodeRecord = Barcode::where('barcode', $barcode)->first();
        
        if (!$barcodeRecord) {
            return back()->with('error', 'Barkod bulunamadı!')->withInput();
        }

        // Debug log ekle
        \Log::info('Product update debug', [
            'barcode' => $barcode,
            'product_type' => $barcodeRecord->product_type,
            'is_variant' => $barcodeRecord->product_type === 'variant',
            'request_data' => $request->all()
        ]);

        // Eğer varyant ise stok miktarı ve alış fiyatı validasyonu yap
        if ($barcodeRecord->product_type === 'variant') {
            \Log::info('Varyant validasyonu başlıyor', [
                'stockQuantity' => $request->stockQuantity,
                'purchasePrice' => $request->purchasePrice
            ]);
            
            $request->validate([
                'stockQuantity' => 'required|integer|min:0',
                'purchasePrice' => 'nullable|numeric|min:0',
            ]);
            
            \Log::info('Varyant validasyonu başarılı');

            // Sadece stok miktarını güncelle
            $variantData = [
                'stockQuantity' => $request->stockQuantity,
                'stockStatus' => $request->stockQuantity > 0 ? 'inStock' : 'outOfStock',
            ];

            \Log::info('Varyant güncelleme başlıyor', [
                'product_id' => $barcodeRecord->product_id,
                'variation_id' => $barcodeRecord->variation_id,
                'variant_data' => $variantData
            ]);

            $result = $this->shopierService->updateVariant($barcodeRecord->product_id, $barcodeRecord->variation_id, $variantData);

            \Log::info('Varyant güncelleme sonucu', [
                'result' => $result ? 'başarılı' : 'başarısız',
                'product_id' => $barcodeRecord->product_id,
                'variation_id' => $barcodeRecord->variation_id
            ]);

            if ($result) {
                // Barcodes tablosunda stok bilgisini ve diğer alanları güncelle
                $barcodeRecord->update([
                    'stock_status' => $request->stockQuantity > 0 ? 'inStock' : 'outOfStock',
                    'purchase_price' => $request->purchasePrice,
                ]);
                
                return redirect()->route('shopier.products.grouped')->with('success', 'Varyant başarıyla güncellendi!');
            } else {
                return back()->with('error', 'Varyant güncelleme hatası!')->withInput();
            }
        }

        // Ana ürün için tüm validasyonları yap
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|in:true,false',
            'discountedPrice' => 'nullable|numeric|min:0',
            'currency' => 'required|in:TRY,USD,EUR',
            'type' => 'required|in:physical,digital',
            'stockQuantity' => 'nullable|integer|min:0',
            'shippingPayer' => 'required|in:sellerPays,buyerPays',
            'customListing' => 'required|boolean',
            'shippingPrice' => 'nullable|numeric|min:0',
            'purchasePrice' => 'nullable|numeric|min:0',
            'media' => 'nullable|array',
            'media.*' => 'image|mimes:jpeg,png,jpg,webp|max:4096', // Max 4MB
            'existing_media' => 'nullable|array',
            'existing_media.*' => 'url',
            'placementScore' => 'required|integer|min:0',
            'dispatchDuration' => 'required|integer|min:1',
            'customNote' => 'nullable|string|max:500',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'shipping_cost' => 'nullable|numeric|min:0',
            'categoryIds' => 'required|array|min:1',
            'categoryIds.*' => 'required|string',
        ]);

        // İndirim validasyonu
        if ($request->discount === 'true') {
            if (empty($request->discountedPrice)) {
                return back()->withErrors(['discountedPrice' => 'İndirimli fiyat gereklidir.'])->withInput();
            }
            
            if ($request->discountedPrice >= $request->price) {
                return back()->withErrors(['discountedPrice' => 'İndirimli fiyat normal fiyattan düşük olmalıdır.'])->withInput();
            }
        }

        // Mevcut URL'leri al
        $mediaUrls = $request->input('existing_media', []);

        // Yeni resimleri işle ve URL'leri ekle
        if ($request->hasFile('media')) {
            $manager = new ImageManager(new Driver());
            foreach ($request->file('media') as $file) {
                $filename = uniqid('product_', true) . '.' . $file->getClientOriginalExtension();
                
                $image = $manager->read($file);
                $image->scaleDown(width: 1024);
                $encodedImage = $image->toWebp(75);

                Storage::disk('public')->put('products/' . $filename, (string) $encodedImage);
                
                // Tam URL'yi ekle
                $mediaUrls[] = url(Storage::url('products/' . $filename));
            }
        }

        // Kategorileri doğru formatta hazırla
        $categories = [];
        foreach ($request->categoryIds as $categoryId) {
            $categories[] = [
                'categoryId' => $categoryId
            ];
        }

        $data = [
            'title' => $request->title,
            'description' => $request->description ?: 'Ürün açıklaması', // Boş ise default değer
            'priceData' => [
                'price' => $request->price,
                'currency' => $request->currency,
                'discount' => $request->discount === 'true',
                'discountedPrice' => $request->discount === 'true' ? $request->discountedPrice : null,
                'shippingPrice' => $request->shippingPrice ?? 0,
            ],
            'type' => $request->type,
            'stockQuantity' => $request->stockQuantity,
            'stockStatus' => $request->stockQuantity > 0 ? 'inStock' : 'outOfStock',
            'shippingPayer' => $request->shippingPayer,
            'categories' => $categories,
            'placementScore' => $request->placementScore,
            'customListing' => (bool) $request->customListing,
            'customNote' => $request->customNote ?: '', // Boş ise boş string
            'dispatchDuration' => $request->dispatchDuration,
            'media' => []
        ];

        // İndirim yoksa discountedPrice anahtarını priceData'dan kaldır
        if ($request->discount !== 'true') {
            unset($data['priceData']['discountedPrice']);
        }
        // customNote boşsa anahtarı tamamen kaldır
        if (empty($request->customNote)) {
            unset($data['customNote']);
        }

        // Tüm media URL'lerini dataya ekle
        foreach ($mediaUrls as $index => $mediaUrl) {
            $data['media'][] = [
                'type' => 'image',
                'url' => $mediaUrl,
                'placement' => $index + 1
        ];
        }

        // Barcode'dan ürün bilgilerini al
        $barcodeRecord = Barcode::where('barcode', $barcode)->first();
        
        if (!$barcodeRecord) {
            return back()->with('error', 'Barkod bulunamadı!')->withInput();
        }

        $result = $this->shopierService->updateProduct($barcodeRecord->product_id, $data);

        if ($result) {
            // Debug log ekle
            \Log::info('Product update purchase_price debug', [
                'request_purchase_price' => $request->purchase_price,
                'request_purchasePrice' => $request->purchasePrice,
                'barcode_id' => $barcodeRecord->id,
                'old_purchase_price' => $barcodeRecord->purchase_price,
                'all_request_data' => $request->all(),
            ]);

            // Barcodes tablosunda güncelle
        if ($barcodeRecord) {
            $updateData = [
                'product_name' => $result['title'] ?? $barcodeRecord->product_name,
                'category_id' => $result['categories'][0]['id'] ?? $barcodeRecord->category_id,
                'category_name' => $result['categories'][0]['title'] ?? $barcodeRecord->category_name,
                'price' => $result['priceData']['price'] ?? $barcodeRecord->price,
                'discounted_price' => $result['priceData']['discountedPrice'] ?? $barcodeRecord->discounted_price,
                'stock_status' => $result['stockStatus'] ?? $barcodeRecord->stock_status,
                'image_url' => $result['media'][0]['url'] ?? $barcodeRecord->image_url,
                'description' => $result['description'] ?? $barcodeRecord->description,
                'sku' => $result['sku'] ?? $barcodeRecord->sku,
                'shopier_created_at' => isset($result['dateCreated']) ? \Carbon\Carbon::parse($result['dateCreated']) : $barcodeRecord->shopier_created_at,
                'supplier_id' => $request->supplier_id,
                'shipping_cost' => $request->shipping_cost,
            ];
            
            // Sadece purchasePrice değeri varsa güncelle
            if (!empty($request->purchasePrice)) {
                $updateData['purchase_price'] = $request->purchasePrice;
            }
            
            $barcodeRecord->update($updateData);
        }
        
        return redirect()->route('shopier.products.grouped')->with('success', 'Ürün başarıyla güncellendi!');
        } else {
            return back()->with('error', 'Shopier API güncelleme hatası!')->withInput();
        }
    }

    public function destroy($id)
    {
        $result = $this->shopierService->deleteProduct($id);

        if ($result) {
            return redirect()->route('products.index')->with('success', 'Ürün başarıyla silindi!');
        } else {
            return redirect()->route('products.index')->with('error', 'Ürün silinirken bir hata oluştu!');
        }
    }

    public function addVariant($id)
    {
        $product = $this->shopierService->getProduct($id);
        
        if ($product) {
            $variations = $this->shopierService->getVariations();
            $selections = $this->shopierService->getSelections();
            
            return view('products.add-variant', compact('product', 'variations', 'selections'));
        } else {
            return redirect()->route('products.index')->with('error', 'Ürün bulunamadı!');
        }
    }

    public function storeVariant(Request $request, $id)
    {
        $request->validate([
            'variationId' => 'required|string',
            'selectionId' => 'required|string',
            'stockQuantity' => 'required|integer|min:0',
        ]);

        // Varyasyon ve seçenek bilgilerini al
        $variations = $this->shopierService->getVariations();
        $selections = $this->shopierService->getSelections();
        
        $selectedVariation = collect($variations)->firstWhere('id', $request->variationId);
        $selectedSelection = collect($selections)->firstWhere('id', $request->selectionId);
        
        if (!$selectedVariation || !$selectedSelection) {
            return back()->with('error', 'Seçilen varyasyon veya seçenek bulunamadı!');
        }

        $variantData = [
            'variationId' => [$request->variationId],
            'variationTitle' => [$selectedVariation['title'] ?? ''],
            'selectionId' => [$request->selectionId],
            'selectionTitle' => [$selectedSelection['title'] ?? ''],
            'stockQuantity' => $request->stockQuantity,
            'stockStatus' => $request->stockQuantity > 0 ? 'inStock' : 'outOfStock',
        ];

        $result = $this->shopierService->addVariant($id, $variantData);

        if ($result) {
            // Varyant için barcode oluştur
            Barcode::createForVariant($id, $request->variationId . '_' . $request->selectionId);
            
            return redirect()->route('products.index')->with('success', 'Varyant başarıyla eklendi!');
        } else {
            return back()->with('error', 'Varyant eklenirken bir hata oluştu!');
        }
    }

    // Shopier Ürünleri Listesi
    public function shopierProducts(Request $request)
    {
        $currentPage = $request->input('page', 1);
        $limit = 25; // API'den 25 adet ürün al

        $apiResponse = $this->shopierService->getProducts($limit, $currentPage);
        
        // API yanıtından ürünleri ve pagination bilgilerini al
        $productsFromApi = $apiResponse['products'] ?? [];
        $paginationData = $apiResponse['pagination'] ?? [
            'current_page' => $currentPage,
            'limit' => $limit,
            'total_pages' => 1,
            'total_items' => 0
        ];

        if (empty($productsFromApi) && $currentPage > 1) {
            return redirect()->route('shopier.products')->with('info', 'Daha fazla ürün bulunamadı.');
        }

        // Her ürün için stok bilgilerini düzelt
        foreach ($productsFromApi as &$product) {
            // Eğer ürünün varyantları varsa, ana ürünün stok bilgisini 0 yap
            if (!empty($product['variants'])) {
                $product['stockQuantity'] = 0;
                $product['stockStatus'] = 'outOfStock';
            }
        }

        // Laravel pagination objesi oluştur
        $pagination = new \Illuminate\Pagination\LengthAwarePaginator(
            $productsFromApi,
            $paginationData['total_items'],
            $paginationData['limit'],
            $paginationData['current_page'],
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );

        return view('shopier.products.index', compact('productsFromApi', 'pagination'));
    }

    // Gruplandırılmış Ürün Listesi
    public function groupedProducts(Request $request)
    {
        $currentPage = $request->input('page', 1);
        $perPage = 25;

        // Filtre parametreleri
        $barcodeFilter = $request->input('barcode');
        $stockStatus = $request->input('stock_status');
        $categoryFilter = $request->input('category');
        $productName = $request->input('product_name');
        $minPrice = $request->input('min_price');
        $maxPrice = $request->input('max_price');

        // Barcode araması için önce tüm barcode'ları kontrol et
        $barcodeIds = [];
        if ($barcodeFilter) {
            $matchingBarcodes = \App\Models\Barcode::where('barcode', 'like', '%' . $barcodeFilter . '%')->get();
            $barcodeIds = $matchingBarcodes->pluck('product_id')->toArray();
        }

        // Barcodes tablosundan ana ürünleri çek
        $mainBarcodesQuery = \App\Models\Barcode::query()->where('product_type', 'product');
        
        if ($barcodeFilter && !empty($barcodeIds)) {
            $mainBarcodesQuery->whereIn('product_id', $barcodeIds);
        } elseif ($barcodeFilter && empty($barcodeIds)) {
            // Eğer barcode bulunamadıysa boş sonuç döndür
            $mainBarcodesQuery->where('id', 0); // Hiçbir sonuç döndürmez
        }
        
        if ($stockStatus) {
            $mainBarcodesQuery->where('stock_status', $stockStatus);
        }
        if ($categoryFilter) {
            $mainBarcodesQuery->where('category_id', $categoryFilter);
        }
        if ($productName) {
            $mainBarcodesQuery->where('product_name', 'like', '%' . $productName . '%');
        }
        if ($minPrice) {
            $mainBarcodesQuery->where('discounted_price', '>=', $minPrice);
        }
        if ($maxPrice) {
            $mainBarcodesQuery->where('discounted_price', '<=', $maxPrice);
        }
        $mainBarcodes = $mainBarcodesQuery->orderBy('shopier_created_at', 'desc')->paginate($perPage, ['*'], 'page', $currentPage);
        $mainBarcodes->appends($request->query());

        // Kategorileri DB'den çek
        $categories = \App\Models\Barcode::whereNotNull('category_id')
            ->whereNotNull('category_name')
            ->select('category_id', 'category_name')
            ->distinct()
            ->orderBy('category_name')
            ->get()
            ->map(fn($b) => ['id' => $b->category_id, 'title' => $b->category_name])
            ->toArray();

        // Gruplandırılmış ürün listesi oluştur (tüm veriler local DB'den)
        $groupedProducts = [];
        foreach ($mainBarcodes as $mainBarcode) {
            $productId = $mainBarcode->product_id;

            // Varyantları DB'den çek
            $variantBarcodes = \App\Models\Barcode::where('product_id', $productId)
                ->where('product_type', 'variant')->get();

            // Ana ürün — local DB verileri
            $mainLive = [
                'barcode' => $mainBarcode,
                'live_stock_status' => $mainBarcode->stock_status ?? 'outOfStock',
                'live_stock_quantity' => (int) ($mainBarcode->stock_quantity ?? 0),
                'live_price' => (float) ($mainBarcode->price ?? 0),
                'live_discounted_price' => (float) ($mainBarcode->discounted_price ?? 0),
                'not_found' => false,
            ];

            // Varyantlar — local DB verileri
            $variantsLive = [];
            foreach ($variantBarcodes as $variantBarcode) {
                $variantsLive[] = [
                    'barcode' => $variantBarcode,
                    'live_stock_status' => $variantBarcode->stock_status ?? 'outOfStock',
                    'live_stock_quantity' => (int) ($variantBarcode->stock_quantity ?? 0),
                    'live_price' => (float) ($variantBarcode->price ?? 0),
                    'live_discounted_price' => (float) ($variantBarcode->discounted_price ?? 0),
                    'not_found' => false,
                ];
            }

            $groupedProducts[] = [
                'main' => $mainLive,
                'variants' => $variantsLive,
            ];
        }

        // Laravel pagination objesi oluştur
        $pagination = $mainBarcodes;

        return view('shopier.products.grouped', [
            'groupedProducts' => $groupedProducts,
            'pagination' => $pagination,
            'categories' => $categories,
            'request' => $request,
        ]);
    }

    // Shopier Ürünü Düzenleme
    public function editShopierProduct($id)
    {
        $product = $this->shopierService->getProduct($id);
        
        if (!$product) {
            return redirect()->route('shopier.products')->with('error', 'Ürün bulunamadı!');
        }

        $categories = $this->shopierService->getCategories();
        
        return view('shopier.products.edit', compact('product', 'categories'));
    }

    // Shopier Ürünü Güncelleme
    public function updateShopierProduct(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|in:true,false',
            'discountedPrice' => 'nullable|numeric|min:0',
            'currency' => 'required|in:TRY,USD,EUR',
            'type' => 'required|in:physical,digital',
            'stockQuantity' => 'required|integer|min:0',
            'shippingPayer' => 'required|in:sellerPays,buyerPays',
            'customListing' => 'required|boolean',
            'dispatchDuration' => 'required|integer|min:1',
            'shippingPrice' => 'nullable|numeric|min:0',
        ]);

        // İndirim validasyonu
        if ($request->discount === 'true') {
            if (empty($request->discountedPrice)) {
                return back()->withErrors(['discountedPrice' => 'İndirimli fiyat gereklidir.'])->withInput();
            }
            
            if ($request->discountedPrice >= $request->price) {
                return back()->withErrors(['discountedPrice' => 'İndirimli fiyat normal fiyattan düşük olmalıdır.'])->withInput();
            }
        }

        $data = [
            'title' => $request->title,
            'description' => $request->description,
            'priceData' => [
                'price' => $request->price,
                'currency' => $request->currency,
                'discount' => $request->discount === 'true',
                'discountedPrice' => $request->discount === 'true' ? $request->discountedPrice : null,
                'shippingPrice' => $request->shippingPrice ?? 0,
            ],
            'type' => $request->type,
            'stockQuantity' => $request->stockQuantity,
            'stockStatus' => $request->stockQuantity > 0 ? 'inStock' : 'outOfStock',
            'shippingPayer' => $request->shippingPayer,
            'customListing' => (bool) $request->customListing,
            'dispatchDuration' => $request->dispatchDuration,
        ];

        $result = $this->shopierService->updateProduct($id, $data);

        if ($result) {
            return redirect()->route('shopier.products')->with('success', 'Ürün başarıyla güncellendi!');
        } else {
            return back()->with('error', 'Ürün güncellenirken bir hata oluştu!');
        }
    }

    // Shopier Ürünü Silme
    public function destroyShopierProduct($id)
    {
        $result = $this->shopierService->deleteProduct($id);

        if ($result) {
            return redirect()->route('shopier.products')->with('success', 'Ürün başarıyla silindi!');
        } else {
            return redirect()->route('shopier.products')->with('error', 'Ürün silinirken bir hata oluştu!');
        }
    }

    // Shopier Ürününe Varyant Ekleme
    public function addVariantToShopierProduct($id)
    {
        $product = $this->shopierService->getProduct($id);
        
        if (!$product) {
            return redirect()->route('shopier.products')->with('error', 'Ürün bulunamadı!');
        }

        $variations = $this->shopierService->getVariations();
        $selections = $this->shopierService->getSelections();
        
        return view('shopier.products.add-variant', compact('product', 'variations', 'selections'));
    }

    // Shopier Ürününe Varyant Kaydetme
    public function storeVariantToShopierProduct(Request $request, $id)
    {
        try {
            $request->validate([
                'variationId' => 'required|string',
                'selectionId' => 'required|string',
                'stockQuantity' => 'required|integer|min:0',
            ]);

            $variations = $this->shopierService->getVariations();
            $selections = $this->shopierService->getSelections();
            
            $selectedVariation = collect($variations)->firstWhere('id', $request->variationId);
            $selectedSelection = collect($selections)->firstWhere('id', $request->selectionId);
            
            if (!$selectedVariation || !$selectedSelection) {
                return back()->with('error', 'Seçilen varyasyon veya seçenek bulunamadı!');
            }

            \Log::info('Varyant ekleme başlatılıyor', [
                'product_id' => $id,
                'variation_id' => $request->variationId,
                'selection_id' => $request->selectionId,
                'stock_quantity' => $request->stockQuantity,
                'variation_title' => $selectedVariation['title'] ?? '',
                'selection_title' => $selectedSelection['title'] ?? ''
            ]);

            $variantData = [
                'variationId' => [$request->variationId],
                'variationTitle' => [$selectedVariation['title'] ?? ''],
                'selectionId' => [$request->selectionId],
                'selectionTitle' => [$selectedSelection['title'] ?? ''],
                'stockQuantity' => (int) $request->stockQuantity,
                'stockStatus' => (int) $request->stockQuantity > 0 ? 'inStock' : 'outOfStock',
            ];

            $result = $this->shopierService->addVariant($id, $variantData);

            if ($result && !isset($result['error'])) {
                \Log::info('Varyant başarıyla eklendi, barcode oluşturuluyor', [
                    'product_id' => $id,
                    'variation_id' => $request->variationId,
                    'selection_id' => $request->selectionId
                ]);

                // Varyant için barcode oluştur
                Barcode::createForVariant($id, $request->variationId . '_' . $request->selectionId);
                
                \Log::info('Varyant ekleme işlemi tamamlandı', [
                    'product_id' => $id,
                    'variation_id' => $request->variationId,
                    'selection_id' => $request->selectionId,
                    'stock_quantity' => $request->stockQuantity
                ]);
                
                return redirect()->route('shopier.products.grouped')->with('success', 'Varyant başarıyla eklendi!');
            } else {
                $errorMessage = isset($result['error']) ? $result['error'] : 'Varyant eklenirken bir hata oluştu!';
                
                \Log::error('Varyant ekleme başarısız', [
                    'product_id' => $id,
                    'variation_id' => $request->variationId,
                    'selection_id' => $request->selectionId,
                    'stock_quantity' => $request->stockQuantity,
                    'error' => $errorMessage
                ]);
                
                return back()->with('error', $errorMessage);
            }
        } catch (\Exception $e) {
            \Log::error('Varyant ekleme hatası', [
                'product_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return back()->with('error', 'Varyant eklenirken bir hata oluştu: ' . $e->getMessage());
        }
    }

    private function getUploadErrorMessage($errorCode)
    {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return "Dosya boyutu sınırını aşıyor.";
            case UPLOAD_ERR_PARTIAL:
                return "Dosya yüklenirken bir kırılım oluştu.";
            case UPLOAD_ERR_NO_FILE:
                return "Hiçbir dosya yüklenmedi.";
            case UPLOAD_ERR_NO_TMP_DIR:
                return "Geçici klasör bulunamadı.";
            case UPLOAD_ERR_CANT_WRITE:
                return "Dosya yazılırken bir hata oluştu.";
            case UPLOAD_ERR_EXTENSION:
                return "Dosya türü yüklemeye izin verilmiyor.";
            default:
                return "Bilinmeyen bir yükleme hatası oluştu.";
        }
    }

    public function printBarcodes($productId)
    {
        try {
            // Ana ürünü ve varyantlarını al
            $mainProduct = Barcode::where('product_id', $productId)
                ->where('product_type', 'product')
                ->first();

            if (!$mainProduct) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ana ürün bulunamadı.'
                ]);
            }

            $variants = Barcode::where('product_id', $productId)
                ->where('product_type', 'variant')
                ->get();

            // Shopier API'den güncel stok bilgilerini al
            $productData = $this->shopierService->getProduct($productId);
            
            $barcodesToPrint = [];

            if (count($variants) > 0) {
                // Varyant varsa sadece varyantların barkodlarını ekle
                foreach ($variants as $variant) {
                    if ($variant->barcode) {
                        $stockQuantity = 0;
                        $variantName = $variant->product_name;
                        // Varyant stok bilgisini API'den al
                        if ($productData && $productData['variants']) {
                            $variationParts = explode('_', $variant->variation_id);
                            if (count($variationParts) === 2) {
                                foreach ($productData['variants'] as $apiVariant) {
                                    $variantVariationId = $apiVariant['variationId'][0] ?? $apiVariant['variationId'];
                                    $variantSelectionId = $apiVariant['selectionId'][0] ?? $apiVariant['selectionId'];
                                    if ($variantVariationId === $variationParts[0] && $variantSelectionId === $variationParts[1]) {
                                        $stockQuantity = $apiVariant['stockQuantity'] ?? 0;
                                        // Sadece section (seçenek) adı
                                        if (isset($apiVariant['selectionTitle'][0])) {
                                            $variantName = $apiVariant['selectionTitle'][0];
                                        } elseif (isset($apiVariant['selectionTitle'])) {
                                            $variantName = $apiVariant['selectionTitle'];
                                        }
                                        break;
                                    }
                                }
                            }
                        }
                        $barcodesToPrint[] = [
                            'barcode' => $variant->barcode,
                            'product_name' => $variantName,
                            'stock_quantity' => $stockQuantity,
                            'type' => 'variant'
                        ];
                    }
                }
            } else {
                // Varyant yoksa ana ürünün barkodunu ekle
                if ($mainProduct->barcode) {
                    $stockQuantity = 0;
                    if ($productData) {
                        $stockQuantity = $productData['stockQuantity'] ?? 0;
                    }
                    $barcodesToPrint[] = [
                        'barcode' => $mainProduct->barcode,
                        'product_name' => $mainProduct->product_name,
                        'stock_quantity' => $stockQuantity,
                        'type' => 'main'
                    ];
                }
            }

            if (empty($barcodesToPrint)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bu ürün için barkod bulunamadı.'
                ]);
            }

            // Barkod görsellerini senkron olarak oluştur
            $barcodeController = app(\App\Http\Controllers\BarcodeController::class);
            foreach ($barcodesToPrint as $item) {
                try {
                    $barcodeController->generateBarcodeImage($item['barcode']);
                } catch (\Exception $e) {
                    Log::warning('Barkod görseli oluşturulamadı', ['barcode' => $item['barcode'], 'error' => $e->getMessage()]);
                }
            }

            return response()->json([
                'success' => true,
                'ready' => true,
                'message' => 'Barkod görselleri hazır.'
            ]);

        } catch (\Exception $e) {
            Log::error('Barkod yazdırma hatası: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Barkod yazdırma sırasında hata oluştu.'
            ]);
        }
    }

    public function checkBarcodeProgress($jobId)
    {
        $cacheKey = "barcode_generation_progress_{$jobId}";
        $progress = Cache::get($cacheKey);
        
        Log::info('Progress kontrolü', [
            'job_id' => $jobId,
            'cache_key' => $cacheKey,
            'progress_exists' => $progress ? 'true' : 'false',
            'progress_data' => $progress
        ]);
        
        if (!$progress) {
            return response()->json([
                'success' => false,
                'message' => 'Progress bilgisi bulunamadı. Job ID: ' . $jobId,
                'debug' => [
                    'job_id' => $jobId,
                    'cache_key' => $cacheKey,
                    'cache_exists' => Cache::has($cacheKey)
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'progress' => $progress
        ]);
    }

    /**
     * Shopier API'den gelen varyant bilgilerini anahtar ile bulur
     */
    private function getShopierVariantInfo($productData, $variation_id)
    {
        if (!$productData || !isset($productData['variants'])) {
            return null;
        }
        foreach ($productData['variants'] as $apiVariant) {
            $variantVariationId = $apiVariant['variationId'][0] ?? $apiVariant['variationId'];
            $variantSelectionId = $apiVariant['selectionId'][0] ?? $apiVariant['selectionId'];
            $key = $variantVariationId . '_' . $variantSelectionId;
            if ($key === $variation_id) {
                return [
                    'stockQuantity' => $apiVariant['stockQuantity'] ?? 0,
                    'productName' => $apiVariant['selectionTitle'][0] ?? $apiVariant['selectionTitle'] ?? null
                ];
            }
        }
        return null;
    }

    public function getBarcodeHtml($productId)
    {
        try {
            \Log::info('Barkod HTML başlatılıyor', ['product_id' => $productId]);
            
            // Ana ürünü ve varyantlarını al
            $mainProduct = Barcode::where('product_id', $productId)
                ->where('product_type', 'product')
                ->first();

            if (!$mainProduct) {
                \Log::warning('Ana ürün bulunamadı', ['product_id' => $productId]);
                return response()->json([
                    'success' => false,
                    'message' => 'Ana ürün bulunamadı.'
                ]);
            }

            $variants = Barcode::where('product_id', $productId)
                ->where('product_type', 'variant')
                ->get();

            \Log::info('Varyant sayısı', ['variant_count' => count($variants)]);

            // Shopier API'den güncel stok bilgilerini al
            $productData = $this->shopierService->getProduct($productId);
            \Log::info('Shopier API yanıtı', [
                'productData_exists' => !empty($productData),
                'variants_exists' => isset($productData['variants']),
                'variants_count' => isset($productData['variants']) ? count($productData['variants']) : 0
            ]);
            
            $barcodesToPrint = [];

            if (count($variants) > 0) {
                // Varyantlar için stok bilgilerini al
                foreach ($variants as $variant) {
                    \Log::info('Varyant işleniyor', [
                        'variant_id' => $variant->id,
                        'barcode' => $variant->barcode,
                        'variation_id' => $variant->variation_id,
                        'product_name' => $variant->product_name
                    ]);
                    
                    if ($variant->barcode) {
                        $stockQuantity = 0;
                        $variantName = $variant->product_name;
                        
                        // Varyant stok bilgisini API'den al (grouped sayfasındaki gibi)
                        if ($productData && !empty($productData['variants']) && $variant->variation_id) {
                            $variationParts = explode('_', $variant->variation_id);
                            \Log::info('Variation parts', ['parts' => $variationParts]);
                            
                            if (count($variationParts) === 2) {
                                foreach ($productData['variants'] as $apiVariant) {
                                    $variantVariationId = $apiVariant['variationId'][0] ?? $apiVariant['variationId'];
                                    $variantSelectionId = $apiVariant['selectionId'][0] ?? $apiVariant['selectionId'];
                                    
                                    \Log::info('API varyant kontrolü', [
                                        'api_variation_id' => $variantVariationId,
                                        'api_selection_id' => $variantSelectionId,
                                        'db_variation_id' => $variationParts[0],
                                        'db_selection_id' => $variationParts[1],
                                        'match' => ($variantVariationId === $variationParts[0] && $variantSelectionId === $variationParts[1])
                                    ]);
                                    
                                    if ($variantVariationId === $variationParts[0] && $variantSelectionId === $variationParts[1]) {
                                        $stockQuantity = $apiVariant['stockQuantity'] ?? 0;
                                        // Varyant adını al
                                        if (isset($apiVariant['selectionTitle'][0])) {
                                            $variantName = $apiVariant['selectionTitle'][0];
                                        } elseif (isset($apiVariant['selectionTitle'])) {
                                            $variantName = $apiVariant['selectionTitle'];
                                        }
                                        
                                        \Log::info('Varyant eşleşti', [
                                            'stock_quantity' => $stockQuantity,
                                            'variant_name' => $variantName
                                        ]);
                                        break;
                                    }
                                }
                            }
                        }
                        
                        \Log::info('Varyant stok kontrolü', [
                            'stock_quantity' => $stockQuantity,
                            'will_add' => $stockQuantity > 1
                        ]);
                        
                        // Sadece stok >= 1 olan varyantları ekle
                        if ($stockQuantity >= 1) {
                            $barcodesToPrint[] = [
                                'barcode' => $variant->barcode,
                                'product_name' => $variantName,
                                'stock_quantity' => $stockQuantity,
                                'type' => 'variant'
                            ];
                            \Log::info('Varyant eklendi', [
                                'barcode' => $variant->barcode,
                                'product_name' => $variantName,
                                'stock_quantity' => $stockQuantity
                            ]);
                        }
                    }
                }
            } else {
                // Ana ürün için stok kontrolü
                if ($mainProduct->barcode && $productData) {
                    $stockQuantity = $productData['stockQuantity'] ?? 0;
                    \Log::info('Ana ürün stok kontrolü', [
                        'stock_quantity' => $stockQuantity,
                        'will_add' => $stockQuantity > 1
                    ]);
                    
                    if ($stockQuantity >= 1) {
                        $barcodesToPrint[] = [
                            'barcode' => $mainProduct->barcode,
                            'product_name' => $mainProduct->product_name,
                            'stock_quantity' => $stockQuantity,
                            'type' => 'main'
                        ];
                        \Log::info('Ana ürün eklendi', [
                            'barcode' => $mainProduct->barcode,
                            'product_name' => $mainProduct->product_name,
                            'stock_quantity' => $stockQuantity
                        ]);
                    }
                }
            }

            \Log::info('Toplam eklenecek barkod sayısı', ['count' => count($barcodesToPrint)]);

            if (empty($barcodesToPrint)) {
                \Log::warning('Barkod bulunamadı - boş liste');
                return response()->json([
                    'success' => false,
                    'message' => 'Bu ürün için barkod bulunamadı.'
                ]);
            }

            // Barkod HTML'ini oluştur
            $html = '<div class="barcode-container">';
            foreach ($barcodesToPrint as $item) {
                $barcodeImageUrl = url('/barcodes/generate/' . $item['barcode']);
                $stockQuantity = max(1, $item['stock_quantity']);
                $displayName = $item['product_name'];
                
                // Varyant için ana ürün adını da ekle
                if ($item['type'] === 'variant' && $productData) {
                    $mainProductTitle = $productData['title'] ?? '';
                    if ($mainProductTitle && $mainProductTitle !== $item['product_name']) {
                        $displayName = $mainProductTitle . ' - ' . $item['product_name'];
                    }
                }
                
                for ($i = 0; $i < $stockQuantity; $i++) {
                    $cssClass = $item['type'] === 'main' ? 'barcode-item main-product' : 'barcode-item variant-product';
                    $html .= '<div class="' . $cssClass . '">';
                    $html .= '<img src="' . $barcodeImageUrl . '" alt="Barkod" class="barcode-image">';
                    $html .= '<div class="product-name">' . htmlspecialchars($displayName) . '</div>';
                    $html .= '<div class="barcode-number">' . $item['barcode'] . '</div>';
                    $html .= '</div>';
                }
            }
            $html .= '</div>';

            \Log::info('Barkod HTML başarıyla oluşturuldu');
            return response()->json([
                'success' => true,
                'html' => $html
            ]);

        } catch (\Exception $e) {
            \Log::error('Barkod HTML oluşturma hatası: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Barkod HTML oluşturma sırasında hata oluştu.'
            ]);
        }
    }

    public function getSingleBarcodeHtml(Request $request)
    {
        try {
            $barcode = $request->get('barcode');
            $quantity = (int) $request->get('quantity', 1);

            if (!$barcode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Barkod parametresi gerekli.'
                ]);
            }

            $barcodeRecord = Barcode::where('barcode', $barcode)->first();
            if (!$barcodeRecord) {
                return response()->json([
                    'success' => false,
                    'message' => 'Barkod bulunamadı.'
                ]);
            }

            $productData = $this->shopierService->getProduct($barcodeRecord->product_id);
            $productName = $barcodeRecord->product_name;
            $stockQuantity = 0;

            if ($barcodeRecord->product_type === 'variant') {
                $info = $this->getShopierVariantInfo($productData, $barcodeRecord->variation_id);
                if ($info) {
                    $productName = $info['productName'] ?? $productName;
                    $stockQuantity = $info['stockQuantity'] ?? 0;
                }
            } else {
                $productName = $productData['title'] ?? $productName;
                $stockQuantity = $productData['stockQuantity'] ?? 0;
            }

            // (İsteğe bağlı) Stok kontrolü: Eğer stok > 1 olmasını istiyorsanız aşağıdaki satırı açabilirsiniz
            // if ($stockQuantity <= 1) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Bu varyant için yeterli stok yok.'
            //     ]);
            // }

            $html = '<div class="barcode-container">';
            $barcodeImageUrl = url('/barcodes/generate/' . $barcode);
            for ($i = 0; $i < $quantity; $i++) {
                $html .= '<div class="barcode-item main-product">';
                $html .= '<img src="' . $barcodeImageUrl . '" alt="Barkod" class="barcode-image">';
                $html .= '<div class="product-name">' . htmlspecialchars($productName) . '</div>';
                $html .= '<div class="barcode-number">' . $barcode . '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';

            return response()->json([
                'success' => true,
                'html' => $html
            ]);

        } catch (\Exception $e) {
            \Log::error('Tek barkod HTML oluşturma hatası: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Barkod HTML oluşturma sırasında hata oluştu.'
            ]);
        }
    }

    public function generateVariantBarcodePdf(Request $request)
    {
        try {
            $barcode = $request->get('barcode');
            $quantity = (int) $request->get('quantity', 1);
            $productName = $request->get('product_name', 'Ürün');
            
            if (!$barcode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Barkod parametresi gerekli.'
                ]);
            }

            // Barkod HTML'ini oluştur
            $html = '<div class="barcode-container">';
            $barcodeImageUrl = url('/barcodes/generate/' . $barcode);
            
            for ($i = 0; $i < $quantity; $i++) {
                $html .= '<div class="barcode-item">';
                $html .= '<img src="' . $barcodeImageUrl . '" alt="Barkod" class="barcode-image">';
                $html .= '<div class="product-name">' . htmlspecialchars($productName) . '</div>';
                $html .= '<div class="barcode-number">' . $barcode . '</div>';
                $html .= '</div>';
            }
            $html .= '</div>';

            return response()->json([
                'success' => true,
                'html' => $html
            ]);

        } catch (\Exception $e) {
            Log::error('Varyant barkod PDF oluşturma hatası: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Barkod PDF oluşturma sırasında hata oluştu.'
            ]);
        }
    }
}
