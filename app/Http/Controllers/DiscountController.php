<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ShopierService;
use Illuminate\Support\Facades\Log;

class DiscountController extends Controller
{
    protected $shopierService;

    public function __construct(ShopierService $shopierService)
    {
        $this->shopierService = $shopierService;
    }

    /**
     * Otomatik indirimleri listele
     */
    public function index(Request $request)
    {
        $currentPage = $request->input('page', 1);
        $perPage = 20;

        $response = $this->shopierService->getAutomaticDiscounts($perPage, $currentPage);
        $discounts = $response['discounts'] ?? [];
        $pagination = $response['pagination'] ?? [];

        // Debug: Log the first discount structure to see what keys are available
        if (!empty($discounts)) {
            \Log::info('First discount structure:', [
                'discount' => $discounts[0] ?? 'no_discounts',
                'keys' => array_keys($discounts[0] ?? [])
            ]);
            
            // Ensure all discounts have required fields with defaults
            foreach ($discounts as &$discount) {
                $discount['type'] = $discount['type'] ?? 'unknown';
                $discount['scope'] = $discount['scope'] ?? 'unknown';
                $discount['requirement'] = $discount['requirement'] ?? 'unknown';
                $discount['currency'] = $discount['currency'] ?? 'TRY';
                $discount['amountOff'] = $discount['amountOff'] ?? 0;
                $discount['percentOff'] = $discount['percentOff'] ?? 0;
                $discount['amountMinimum'] = $discount['amountMinimum'] ?? 0;
                $discount['quantityMinimum'] = $discount['quantityMinimum'] ?? 0;
            }
        }

        // Laravel pagination objesi oluştur
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $discounts,
            $pagination['total_items'] ?? count($discounts),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );

        $paginator->appends($request->query());

        return view('discounts.index', compact('paginator', 'discounts'));
    }

    /**
     * Yeni indirim oluşturma formu
     */
    public function create()
    {
        // Ürün ve kategori listelerini al (API limit 50)
        $products = $this->shopierService->getProducts(50, 1);
        $categories = $this->shopierService->getCategories();

        // Debug log'ları
        \Log::info('DiscountController create - Products data:', [
            'products_type' => gettype($products),
            'products_keys' => is_array($products) ? array_keys($products) : 'not_array',
            'products_count' => is_array($products) ? count($products) : 0,
            'products_products_count' => isset($products['products']) ? count($products['products']) : 0,
            'products_sample' => isset($products['products']) && !empty($products['products']) ? array_slice($products['products'], 0, 2) : 'empty'
        ]);

        \Log::info('DiscountController create - Categories data:', [
            'categories_type' => gettype($categories),
            'categories_count' => is_array($categories) ? count($categories) : 0,
            'categories_sample' => is_array($categories) && !empty($categories) ? array_slice($categories, 0, 2) : 'empty'
        ]);

        return view('discounts.create', compact('products', 'categories'));
    }

    /**
     * Yeni indirim kaydet
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'scope' => 'required|in:all,selectedProducts,selectedCategories',
            'type' => 'required|in:amount,percent',
            'requirement' => 'required|in:amount,quantity',
            'currency' => 'required|in:TRY,USD,EUR',
            'startsAt' => 'required|date|after_or_equal:today',
            'expiresAt' => 'required|date|after:startsAt',
            'productIds' => 'nullable|string',
            'categoryIds' => 'nullable|array',
            'amountOff' => 'nullable|numeric|min:0',
            'percentOff' => 'nullable|numeric|min:0|max:100',
            'amountMinimum' => 'nullable|numeric|min:0',
            'quantityMinimum' => 'nullable|integer|min:1',
        ]);

        // Scope'a göre ek validasyon
        if ($validated['scope'] === 'selectedCategories' && empty($validated['categoryIds'])) {
            return back()->withInput()->withErrors(['categoryIds' => 'Seçili kategoriler kapsamı için en az bir kategori seçmelisiniz.']);
        }

        if ($validated['scope'] === 'selectedProducts' && empty($validated['productIds'])) {
            return back()->withInput()->withErrors(['productIds' => 'Seçili ürünler kapsamı için en az bir ürün seçmelisiniz.']);
        }

        // productIds'i diziye çevir
        $productIds = [];
        if (!empty($validated['productIds'])) {
            $productIds = array_filter(array_map('trim', explode(',', $validated['productIds'])));
        }

        // Veri hazırla
        $data = [
            'title' => $validated['title'],
            'scope' => $validated['scope'],
            'type' => $validated['type'],
            'requirement' => $validated['requirement'],
            'currency' => $validated['currency'],
            'startsAt' => $validated['startsAt'] . '+0300', // yyyy-MM-ddZ format (e.g., 2022-07-21+0300)
            'expiresAt' => $validated['expiresAt'] . '+0300', // yyyy-MM-ddZ format (e.g., 2022-07-21+0300)
        ];

        // İndirim türüne göre değer ekle
        if ($validated['type'] === 'amount') {
            $data['amountOff'] = $validated['amountOff'];
        } else {
            $data['percentOff'] = $validated['percentOff'];
        }

        // Gereksinim türüne göre değer ekle
        if ($validated['requirement'] === 'amount') {
            $data['amountMinimum'] = $validated['amountMinimum'];
        } else {
            $data['quantityMinimum'] = $validated['quantityMinimum'];
        }

        // Scope'a göre ID'leri ekle
        if ($validated['scope'] === 'selectedProducts' && !empty($productIds)) {
            $data['productIds'] = $productIds;
        }

        if ($validated['scope'] === 'selectedCategories' && !empty($validated['categoryIds'])) {
            $data['categoryIds'] = $validated['categoryIds'];
        }

        $result = $this->shopierService->createAutomaticDiscount($data);

        if ($result) {
            return redirect()->route('discounts.index')->with('success', 'Otomatik indirim başarıyla oluşturuldu.');
        } else {
            // Shopier API'den gelen hata mesajını al
            $errorMessage = 'İndirim oluşturulurken bir hata oluştu.';
            
            // Eğer ShopierService'den hata mesajı geldiyse onu kullan
            if (method_exists($this->shopierService, 'getLastError')) {
                $lastError = $this->shopierService->getLastError();
                if ($lastError) {
                    $errorMessage = $lastError;
                }
            }
            
            return back()->withInput()->withErrors(['error' => $errorMessage]);
        }
    }

    /**
     * İndirim detayını göster
     */
    public function show($id)
    {
        $discount = $this->shopierService->getAutomaticDiscount($id);

        if (!$discount) {
            return redirect()->route('discounts.index')->with('error', 'İndirim bulunamadı.');
        }

        // Kategori isimlerini al
        $categoryNames = [];
        if ($discount['scope'] === 'selectedCategories' && !empty($discount['categoryIds'])) {
            $categories = $this->shopierService->getCategories();
            
            // Kategorileri ID'ye göre indexle
            $categoryMap = [];
            foreach ($categories as $category) {
                $categoryMap[$category['id']] = $category['title'];
            }
            
            // İndirimdeki kategori ID'lerini isimlere çevir
            foreach ($discount['categoryIds'] as $categoryId) {
                if (isset($categoryMap[$categoryId])) {
                    $categoryNames[$categoryId] = $categoryMap[$categoryId];
                } else {
                    // Eğer cache'de bulunamazsa ID'yi kullan
                    $categoryNames[$categoryId] = $categoryId;
                }
            }
        }

        return view('discounts.show', compact('discount', 'categoryNames'));
    }

    /**
     * İndirim düzenleme formu
     */
    public function edit($id)
    {
        $discount = $this->shopierService->getAutomaticDiscount($id);

        if (!$discount) {
            return redirect()->route('discounts.index')->with('error', 'İndirim bulunamadı.');
        }

        // Ürün ve kategori listelerini al (API limit 50)
        $products = $this->shopierService->getProducts(50, 1);
        $categories = $this->shopierService->getCategories();

        // Kategori isimlerini al
        $categoryNames = [];
        if ($discount['scope'] === 'selectedCategories' && !empty($discount['categoryIds'])) {
            // Kategorileri ID'ye göre indexle
            $categoryMap = [];
            foreach ($categories as $category) {
                $categoryMap[$category['id']] = $category['title'];
            }
            
            // İndirimdeki kategori ID'lerini isimlere çevir
            foreach ($discount['categoryIds'] as $categoryId) {
                if (isset($categoryMap[$categoryId])) {
                    $categoryNames[$categoryId] = $categoryMap[$categoryId];
                } else {
                    // Eğer cache'de bulunamazsa ID'yi kullan
                    $categoryNames[$categoryId] = $categoryId;
                }
            }
        }

        return view('discounts.edit', compact('discount', 'products', 'categories', 'categoryNames'));
    }

    /**
     * İndirim güncelle
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'scope' => 'required|in:all,selectedProducts,selectedCategories',
            'type' => 'required|in:amount,percent',
            'requirement' => 'required|in:amount,quantity',
            'currency' => 'required|in:TRY,USD,EUR',
            'startsAt' => 'required|date|after_or_equal:today',
            'expiresAt' => 'required|date|after:startsAt',
            'productIds' => 'nullable|string',
            'categoryIds' => 'nullable|array',
            'amountOff' => 'nullable|numeric|min:0',
            'percentOff' => 'nullable|numeric|min:0|max:100',
            'amountMinimum' => 'nullable|numeric|min:0',
            'quantityMinimum' => 'nullable|integer|min:1',
        ]);

        // Scope'a göre ek validasyon
        if ($validated['scope'] === 'selectedCategories' && empty($validated['categoryIds'])) {
            return back()->withInput()->withErrors(['categoryIds' => 'Seçili kategoriler kapsamı için en az bir kategori seçmelisiniz.']);
        }

        if ($validated['scope'] === 'selectedProducts' && empty($validated['productIds'])) {
            return back()->withInput()->withErrors(['productIds' => 'Seçili ürünler kapsamı için en az bir ürün seçmelisiniz.']);
        }

        // productIds'i diziye çevir
        $productIds = [];
        if (!empty($validated['productIds'])) {
            $productIds = array_filter(array_map('trim', explode(',', $validated['productIds'])));
        }

        // Veri hazırla
        $data = [
            'title' => $validated['title'],
            'scope' => $validated['scope'],
            'type' => $validated['type'],
            'requirement' => $validated['requirement'],
            'currency' => $validated['currency'],
            'startsAt' => $validated['startsAt'] . '+0300', // yyyy-MM-ddZ format (e.g., 2022-07-21+0300)
            'expiresAt' => $validated['expiresAt'] . '+0300', // yyyy-MM-ddZ format (e.g., 2022-07-21+0300)
        ];

        // İndirim türüne göre değer ekle
        if ($validated['type'] === 'amount') {
            $data['amountOff'] = $validated['amountOff'];
        } else {
            $data['percentOff'] = $validated['percentOff'];
        }

        // Gereksinim türüne göre değer ekle
        if ($validated['requirement'] === 'amount') {
            $data['amountMinimum'] = $validated['amountMinimum'];
        } else {
            $data['quantityMinimum'] = $validated['quantityMinimum'];
        }

        // Scope'a göre ID'leri ekle
        if ($validated['scope'] === 'selectedProducts' && !empty($productIds)) {
            $data['productIds'] = $productIds;
        }

        if ($validated['scope'] === 'selectedCategories' && !empty($validated['categoryIds'])) {
            $data['categoryIds'] = $validated['categoryIds'];
        }

        $result = $this->shopierService->updateAutomaticDiscount($id, $data);

        if ($result) {
            return redirect()->route('discounts.index')->with('success', 'Otomatik indirim başarıyla güncellendi.');
        } else {
            return back()->withInput()->withErrors(['error' => 'İndirim güncellenirken bir hata oluştu.']);
        }
    }

    /**
     * İndirim sil
     */
    public function destroy($id)
    {
        $result = $this->shopierService->deleteAutomaticDiscount($id);

        if ($result) {
            return redirect()->route('discounts.index')->with('success', 'Otomatik indirim başarıyla silindi.');
        } else {
            return redirect()->route('discounts.index')->with('error', 'İndirim silinirken bir hata oluştu.');
        }
    }

    public function productsAjax(Request $request)
    {
        $page = $request->input('page', 1);
        $q = $request->input('q', '');
        $perPage = 25;

        $response = $this->shopierService->getProducts($perPage, $page, $q);
        $products = $response['products'] ?? [];
        $pagination = $response['pagination'] ?? [];

        $results = [];
        foreach ($products as $product) {
            $results[] = [
                'id' => $product['id'],
                'text' => $product['title'],
            ];
        }

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => ($page < ($pagination['total_pages'] ?? 1))
            ]
        ]);
    }
} 