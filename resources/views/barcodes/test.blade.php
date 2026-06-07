<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Barkod Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .test-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
        }
        .test-item {
            margin: 20px 0;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .barcode-display {
            text-align: center;
            margin: 10px 0;
        }
        .barcode-image {
            max-width: 300px;
            height: auto;
            border: 1px solid #ccc;
        }
        .barcode-fallback {
            font-family: monospace;
            font-size: 16px;
            font-weight: bold;
            padding: 10px;
            border: 1px solid #000;
            background: #f8f9fa;
            display: inline-block;
        }
        .test-form {
            margin: 20px 0;
        }
        .form-group {
            margin: 10px 0;
        }
        label {
            display: inline-block;
            width: 120px;
            font-weight: bold;
        }
        input, select {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        button {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #0056b3;
        }
        .status {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
        }
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>Barkod Test Sayfası</h1>
        
        <div class="test-form">
            <h3>Yeni Barkod Test Et</h3>
            <form method="GET" action="{{ route('barcodes.test') }}">
                <div class="form-group">
                    <label>Barkod:</label>
                    <input type="text" name="barcode" value="{{ request('barcode', '8882826805661') }}" required>
                </div>
                <div class="form-group">
                    <label>Boyut:</label>
                    <select name="size">
                        <option value="40x20" {{ request('size') == '40x20' ? 'selected' : '' }}>40x20mm</option>
                        <option value="50x30" {{ request('size') == '50x30' ? 'selected' : '' }}>50x30mm</option>
                        <option value="60x40" {{ request('size') == '60x40' ? 'selected' : '' }}>60x40mm</option>
                    </select>
                </div>
                <button type="submit">Test Et</button>
            </form>
        </div>

        @if(request('barcode'))
            <div class="test-item">
                <h3>Test Sonucu</h3>
                <p><strong>Barkod:</strong> {{ request('barcode') }}</p>
                <p><strong>Boyut:</strong> {{ request('size', '40x20') }}</p>
                
                <div class="barcode-display">
                    @php
                        $barcode = request('barcode');
                        $size = request('size', '40x20');
                        $sizes = [
                            '40x20' => ['width' => 40, 'height' => 20],
                            '50x30' => ['width' => 50, 'height' => 30],
                            '60x40' => ['width' => 60, 'height' => 40]
                        ];
                        $labelSize = $sizes[$size];
                        
                        // Barkod oluştur
                        $controller = app(\App\Http\Controllers\BarcodeController::class);
                        $barcodeImageUrl = $controller->generateBarcodeImage($barcode, $labelSize);
                    @endphp
                    
                    @if($barcodeImageUrl)
                        <img src="{{ $barcodeImageUrl }}" alt="Barkod" class="barcode-image">
                        <div class="status success">✓ Barkod başarıyla oluşturuldu</div>
                    @else
                        <div class="barcode-fallback">{{ $barcode }}</div>
                        <div class="status error">✗ Barkod oluşturulamadı (fallback gösteriliyor)</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="test-item">
            <h3>Sistem Durumu</h3>
            <ul>
                <li><strong>Storage Klasörü:</strong> 
                    @if(file_exists(storage_path('app/public/barcodes')))
                        <span style="color: green;">✓ Mevcut</span>
                    @else
                        <span style="color: red;">✗ Bulunamadı</span>
                    @endif
                </li>
                <li><strong>Barcode Paketi:</strong> 
                    @if(class_exists('Milon\Barcode\DNS1D'))
                        <span style="color: green;">✓ Yüklü</span>
                    @else
                        <span style="color: red;">✗ Yüklü değil</span>
                    @endif
                </li>
                <li><strong>Cache Dosyaları:</strong> 
                    @php
                        $cacheFiles = glob(storage_path('app/public/barcodes/*.png'));
                        $cacheCount = count($cacheFiles);
                    @endphp
                    <span style="color: blue;">{{ $cacheCount }} dosya</span>
                </li>
            </ul>
        </div>

        <div class="test-item">
            <h3>Cache Temizleme</h3>
            <p>Barkod cache dosyalarını temizlemek için:</p>
            <code>php artisan barcode:clear-cache</code>
        </div>
    </div>
</body>
</html> 