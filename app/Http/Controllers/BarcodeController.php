<?php

namespace App\Http\Controllers;

use App\Models\Barcode;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Milon\Barcode\DNS1D;
use Milon\Barcode\DNS2D;
use PDF;

class BarcodeController extends Controller
{
    public function assign(Request $request)
    {
        $product_id = $request->query('product_id');
        $product_type = $request->query('product_type');
        $title = $request->query('title');
        $variation_id = $request->query('variation_id');

        if (!$product_id || !$title) {
            return redirect()->route('products.index')->with('error', 'Barkod atanacak ürün bilgisi eksik.');
        }

        $suppliers = Supplier::all();
        $autoBarcode = \App\Models\Barcode::generateUniqueBarcode();

        return view('barcodes.assign', compact('product_id', 'product_type', 'title', 'suppliers', 'autoBarcode', 'variation_id'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|string',
            'product_type' => 'required|in:product,variant',
            'variation_id' => 'nullable|string|required_if:product_type,variant',
            'barcode' => 'required|string|unique:barcodes,barcode',
            'supplier_id' => 'nullable|exists:suppliers,id',
        ]);

        Barcode::create($validated);

        return redirect()->route('products.index')->with('success', 'Barkod başarıyla atandı.');
    }

    public function print(Request $request)
    {
        try {
            $request->validate([
                'barcode' => 'required|string|exists:barcodes,barcode',
                'quantity' => 'required|integer|min:1|max:100',
                'size' => 'required|in:40x20,50x30,60x40',
                'include_price' => 'required|in:0,1',
                'include_product_name' => 'required|in:0,1',
                'show_barcode_number' => 'required|in:0,1',
                'barcode_number_size' => 'required|in:small,medium,large',
                'show_barcode_image_text' => 'required|in:0,1'
            ]);

            $barcode = Barcode::where('barcode', $request->barcode)->first();
            
            if (!$barcode) {
                abort(404, 'Barkod bulunamadı');
            }

            // Barkod boyutlarını ayarla
            $sizes = [
                '40x20' => ['width' => 40, 'height' => 20, 'font_size' => 8],
                '50x30' => ['width' => 50, 'height' => 30, 'font_size' => 10],
                '60x40' => ['width' => 60, 'height' => 40, 'font_size' => 12]
            ];

            $labelSize = $sizes[$request->size];
            
            $includePrice = $request->include_price == '1';
            $includeProductName = $request->include_product_name == '1';
            $showBarcodeNumber = $request->show_barcode_number == '1';
            $barcodeNumberSize = $request->barcode_number_size;
            $showBarcodeImageText = $request->show_barcode_image_text == '1';
            
            // Barkod görselinin altındaki metni kontrol et
            $hidehrt = $showBarcodeImageText ? 'False' : 'True';
            
            // Yerel barkod oluşturma (cache ile)
            $barcodeImageUrl = $this->generateBarcodeImage($barcode->barcode, $labelSize);
            
            // Fiyat ve ürün bilgilerini al
            $productPrice = null;
            $variantPrice = null;
            $productName = null;
            $variantInfo = null;
            
            if ($includePrice || $includeProductName) {
                // Shopier API'den ürün bilgilerini al
                $shopierService = app(\App\Services\ShopierService::class);
                $product = $shopierService->getProduct($barcode->product_id);
                
                if ($product) {
                    // Ürün adını al
                    if ($includeProductName) {
                        $productName = $product['title'] ?? 'Ürün';
                        
                        // Varyant bilgisini al
                        if ($barcode->product_type === 'variant' && isset($product['variants'])) {
                            foreach ($product['variants'] as $variant) {
                                $variationId = $variant['variationId'][0] ?? null;
                                $selectionId = $variant['selectionId'][0] ?? null;
                                $variationKey = $variationId && $selectionId ? $variationId . '_' . $selectionId : null;
                                
                                if ($variationKey === $barcode->variation_id) {
                                    $variantInfo = '';
                                    if (isset($variant['variationTitle'][0])) {
                                        $variantInfo .= $variant['variationTitle'][0];
                                    }
                                    if (isset($variant['selectionTitle'][0])) {
                                        if ($variantInfo) $variantInfo .= ' / ';
                                        $variantInfo .= $variant['selectionTitle'][0];
                                    }
                                    break;
                                }
                            }
                        }
                    }
                    
                    // Fiyat bilgilerini al
                    if ($includePrice) {
                        if ($barcode->product_type === 'product') {
                            $productPrice = $product['priceData']['price'] ?? 0;
                        } else {
                            // Varyant için fiyat bul
                            if (isset($product['variants'])) {
                                foreach ($product['variants'] as $variant) {
                                    $variationId = $variant['variationId'][0] ?? null;
                                    $selectionId = $variant['selectionId'][0] ?? null;
                                    $variationKey = $variationId && $selectionId ? $variationId . '_' . $selectionId : null;
                                    
                                    if ($variationKey === $barcode->variation_id) {
                                        $variantPrice = $variant['priceData']['price'] ?? $product['priceData']['price'] ?? 0;
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }
            }
            
            // HTML çıktısı ver (PDF yerine)
            return view('barcodes.print', [
                'barcode' => $barcode,
                'quantity' => $request->quantity,
                'labelSize' => $labelSize,
                'includePrice' => $includePrice,
                'includeProductName' => $includeProductName,
                'showBarcodeNumber' => $showBarcodeNumber,
                'barcodeNumberSize' => $barcodeNumberSize,
                'showBarcodeImageText' => $showBarcodeImageText,
                'barcodeImageUrl' => $barcodeImageUrl,
                'productPrice' => $productPrice,
                'variantPrice' => $variantPrice,
                'productName' => $productName,
                'variantInfo' => $variantInfo
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Barkod yazdırma hatası: ' . $e->getMessage(), [
                'barcode' => $request->barcode ?? 'unknown',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'error' => 'Barkod oluşturulurken hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    public function testPrint()
    {
        return view('barcodes.test');
    }

    /**
     * Barkod görseli oluştur (cache ile)
     */
    public function generateBarcodeImage($barcode, $labelSize = null)
    {
        try {
            // Varsayılan boyut ayarla
            if (!$labelSize) {
                $labelSize = ['width' => 100, 'height' => 40, 'font_size' => 10];
            }
            
            // Cache dosya adı
            $cacheFileName = 'barcode_' . md5($barcode . '_' . $labelSize['width'] . 'x' . $labelSize['height']) . '.png';
            $cachePath = storage_path('app/public/barcodes/' . $cacheFileName);
            
            // Cache varsa kullan
            if (file_exists($cachePath)) {
                $imageData = file_get_contents($cachePath);
                return 'data:image/png;base64,' . base64_encode($imageData);
            }
            
            // Barkod formatını belirle
            $barcodeType = $this->determineBarcodeType($barcode);
            
            // Yeni barkod oluştur
            $barcodeGenerator = new DNS1D();
            $barcodeGenerator->setStorPath(storage_path('app/public/barcodes/'));
            
            // Barkod boyutlarını ayarla (Argox OS-2140D için optimize)
            $width = max(1, min(8, $labelSize['width'] / 15)); // 1-8 arası
            $height = max(100, min(200, $labelSize['height'] * 5)); // 100-200 arası
            
            // Barkod görselini oluştur
            $barcodeImageData = $barcodeGenerator->getBarcodePNG($barcode, $barcodeType, $width, $height);
            
            // Cache'e kaydet
            if (!is_dir(dirname($cachePath))) {
                mkdir(dirname($cachePath), 0755, true);
            }
            file_put_contents($cachePath, base64_decode($barcodeImageData));
            
            return 'data:image/png;base64,' . $barcodeImageData;
            
        } catch (\Exception $e) {
            \Log::error('Barkod oluşturma hatası: ' . $e->getMessage(), [
                'barcode' => $barcode,
                'labelSize' => $labelSize
            ]);
            
            // Hata durumunda fallback: sadece metin göster
            return null;
        }
    }
    
    /**
     * Barkod tipini belirle
     */
    private function determineBarcodeType($barcode)
    {
        $length = strlen($barcode);
        
        // EAN-13 (13 haneli)
        if ($length === 13 && is_numeric($barcode)) {
            return 'EAN13';
        }
        
        // EAN-8 (8 haneli)
        if ($length === 8 && is_numeric($barcode)) {
            return 'EAN8';
        }
        
        // UPC-A (12 haneli)
        if ($length === 12 && is_numeric($barcode)) {
            return 'UPCA';
        }
        
        // UPC-E (8 haneli)
        if ($length === 8 && is_numeric($barcode)) {
            return 'UPCE';
        }
        
        // Code 128 (varsayılan)
        return 'C128';
    }

    /**
     * Barkod görselini doğrudan PNG olarak döndür (HTTP response)
     */
    public function serveBarcodeImage($barcode)
    {
        // Varsayılan boyutlar (Argox için)
        $labelSize = ['width' => 100, 'height' => 40, 'font_size' => 10];
        $cacheFileName = 'barcode_' . md5($barcode . '_' . $labelSize['width'] . 'x' . $labelSize['height']) . '.png';
        $cachePath = storage_path('app/public/barcodes/' . $cacheFileName);

        // Eğer dosya yoksa oluştur
        if (!file_exists($cachePath)) {
            $this->generateBarcodeImage($barcode, $labelSize);
        }

        if (file_exists($cachePath)) {
            return response()->file($cachePath, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        } else {
            abort(404, 'Barkod görseli bulunamadı');
        }
    }
}
