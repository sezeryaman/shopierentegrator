<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\BarcodeController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\ShippingController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\OptimizationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/tanitim', function () {
    return view('landing');
})->name('landing');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/dashboard/refresh', [DashboardController::class, 'refresh'])
    ->middleware(['auth', 'verified'])->name('dashboard.refresh');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Ürünler
    Route::get('/products/without-barcode', [ProductController::class, 'withoutBarcode'])->name('products.without-barcode');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::get('/products/barcode-html', [ProductController::class, 'getSingleBarcodeHtml'])->name('products.single-barcode-html');
    Route::get('/products/variant-barcode-pdf', [ProductController::class, 'generateVariantBarcodePdf'])->name('products.variant-barcode-pdf');
    Route::resource('products', ProductController::class)->except(['create', 'edit', 'update']);
    Route::get('/products/{barcode}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{barcode}', [ProductController::class, 'update'])->name('products.update');
    Route::get('/products/{id}/add-variant', [ProductController::class, 'addVariant'])->name('products.add-variant');
    Route::post('/products/{id}/variants', [ProductController::class, 'storeVariant'])->name('products.store-variant');
    Route::get('/shopier-products', [ProductController::class, 'shopierProducts'])->name('shopier.products');
    Route::get('/shopier-products/grouped', [ProductController::class, 'groupedProducts'])->name('shopier.products.grouped');
    Route::get('/shopier-products/{id}/edit', [ProductController::class, 'editShopierProduct'])->name('shopier.products.edit');
    Route::put('/shopier-products/{id}', [ProductController::class, 'updateShopierProduct'])->name('shopier.products.update');
    Route::delete('/shopier-products/{id}', [ProductController::class, 'destroyShopierProduct'])->name('shopier.products.destroy');
    Route::get('/shopier-products/{id}/add-variant', [ProductController::class, 'addVariantToShopierProduct'])->name('shopier.products.add-variant');
    Route::post('/shopier-products/{id}/variants', [ProductController::class, 'storeVariantToShopierProduct'])->name('shopier.products.store-variant');
    Route::get('/products/{productId}/print-barcodes', [ProductController::class, 'printBarcodes'])->name('products.print-barcodes');
    Route::get('/products/{productId}/barcode-html', [ProductController::class, 'getBarcodeHtml'])->name('products.barcode-html');
    Route::get('/barcode-progress/{jobId}', [ProductController::class, 'checkBarcodeProgress'])->name('barcode.progress');

    // Optimizasyon
    Route::prefix('optimization')->name('optimization.')->group(function () {
        Route::get('/dashboard', [OptimizationController::class, 'showOptimizationDashboard'])->name('dashboard');
        Route::post('/run', [OptimizationController::class, 'runOptimizationManually'])->name('run');
        Route::get('/progress', [OptimizationController::class, 'getOptimizationProgress'])->name('progress');
        Route::get('/history', [OptimizationController::class, 'getOptimizationHistory'])->name('history');
        Route::post('/toggle-cron', [OptimizationController::class, 'toggleOptimizationCron'])->name('toggle-cron');
    });

    // Siparişler
    Route::post('/orders/sync-shopier', [OrderController::class, 'syncShopier'])->name('orders.sync-shopier');
    Route::resource('orders', OrderController::class);
    Route::post('/orders/{order}/fulfill', [OrderController::class, 'fulfill'])->name('orders.fulfill');
    Route::get('/orders/shopier', [OrderController::class, 'shopierOrders'])->name('orders.shopier');
    Route::get('/orders/{order}/add-line-item', [OrderController::class, 'addLineItem'])->name('orders.add-line-item');
    Route::post('/orders/{order}/line-items', [OrderController::class, 'storeLineItem'])->name('orders.store-line-item');
    Route::delete('/orders/{order}/line-items/{lineItem}', [OrderController::class, 'deleteLineItem'])->name('orders.delete-line-item');
    Route::post('/orders/search-barcode', [OrderController::class, 'searchBarcode'])->name('orders.search-barcode');
    Route::get('/orders/{order}/print-shipping-label', [OrderController::class, 'printShippingLabel'])->name('orders.print-shipping-label');
    Route::get('/orders/{order}/receipt', [OrderController::class, 'showReceipt'])->name('orders.receipt');
    Route::get('/orders/{order}/receipt-thermal', [OrderController::class, 'showReceiptThermal'])->name('orders.receipt-thermal');

    // İadeler
    Route::resource('refunds', RefundController::class);
    Route::get('/refunds/sync/shopier', [RefundController::class, 'syncFromShopier'])->name('refunds.sync-shopier');

    // İndirimler
    Route::resource('discounts', DiscountController::class);
    Route::get('/discounts/products-ajax', [DiscountController::class, 'productsAjax'])->name('discounts.products-ajax');

    // Barkod Atama
    Route::get('/barcodes/assign', [BarcodeController::class, 'assign'])->name('barcodes.assign');
    Route::post('/barcodes', [BarcodeController::class, 'store'])->name('barcodes.store');
    Route::get('/barcodes/print', [BarcodeController::class, 'print'])->name('barcodes.print');
    Route::get('/barcodes/generate/{barcode}', [BarcodeController::class, 'serveBarcodeImage'])->name('barcodes.generate');
    Route::get('/barcodes/test', [BarcodeController::class, 'testPrint'])->name('barcodes.test');

    // Tedarikçiler
    Route::resource('suppliers', SupplierController::class);

    // Stok
    Route::get('/stock/entry', [StockController::class, 'showStockEntry'])->name('stock.entry');
    Route::post('/stock/entry', [StockController::class, 'storeStockEntry'])->name('stock.entry.store');
    Route::get('/stock/movements', [StockController::class, 'showMovements'])->name('stock.movements');
    Route::get('/stock/status/{barcode}', [StockController::class, 'getStockStatus'])->name('stock.status');
    Route::resource('stock', StockController::class);

    // Kargo Yönetimi
    Route::resource('shippings', ShippingController::class);

    // Raporlama
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/generate', [ReportController::class, 'generateReport'])->name('reports.generate');

    // Cache temizleme route'u
    Route::post('/clear-shopier-cache', function () {
        try {
            // Artisan komutunu çalıştır
            \Artisan::call('shopier:clear-cache', ['type' => 'all']);

            return response()->json([
                'success' => true,
                'message' => 'Shopier cache başarıyla temizlendi!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cache temizleme sırasında hata: ' . $e->getMessage()
            ], 500);
        }
    })->name('clear-shopier-cache');

    // Receipt URL temizleme route'u
    Route::post('/clear-receipt-url', function () {
        try {
            // Session'dan receipt_url'yi temizle
            session()->forget('receipt_url');

            return response()->json([
                'success' => true,
                'message' => 'Receipt URL temizlendi!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'URL temizleme sırasında hata: ' . $e->getMessage()
            ], 500);
        }
    })->name('clear-receipt-url');

    // Debug route for testing Shopier API
    Route::get('/debug/shopier-products', function() {
        $shopierService = app(\App\Services\ShopierService::class);
        $response = $shopierService->getProducts(5, 1);

        dd([
            'response_structure' => $response,
            'first_product' => $response['products'][0] ?? null,
            'first_product_keys' => $response['products'][0] ? array_keys($response['products'][0]) : null
        ]);
    })->name('debug.shopier-products');

    // Debug route for testing specific product
    Route::get('/debug/product/{id}', function($id) {
        $shopierService = app(\App\Services\ShopierService::class);
        $result = $shopierService->getProduct($id);
        $lastError = $shopierService->getLastError();

        dd([
            'product_id' => $id,
            'result' => $result ? 'Found' : 'Not Found',
            'last_error' => $lastError,
            'result_data' => $result
        ]);
    })->name('debug.product');

    // Debug route for testing cleanup logic
    Route::get('/debug/cleanup-test/{id}', function($id) {
        $shopierService = app(\App\Services\ShopierService::class);
        $result = $shopierService->getProduct($id);
        $lastError = $shopierService->getLastError();

        $shouldDelete = false;
        if ($result === null) {
            if ($lastError && (strpos($lastError, '404') !== false || strpos($lastError, 'Product not found') !== false)) {
                $shouldDelete = true;
            }
        }

        dd([
            'product_id' => $id,
            'api_result' => $result ? 'Found' : 'Not Found',
            'last_error' => $lastError,
            'should_delete' => $shouldDelete,
            'error_contains_404' => strpos($lastError, '404') !== false,
            'error_contains_product_not_found' => strpos($lastError, 'Product not found') !== false
        ]);
    })->name('debug.cleanup-test');
});

require __DIR__.'/auth.php';
