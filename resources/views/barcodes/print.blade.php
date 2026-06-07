<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Barkod Yazdır - {{ $barcode->barcode }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 10px;
            background: white;
        }
        .barcode-container {
            display: inline-block;
            margin: 5px;
            text-align: center;
            border: 1px solid #ccc;
            padding: 5px;
            width: {{ $labelSize['width'] }}mm;
            height: {{ $labelSize['height'] }}mm;
            box-sizing: border-box;
            page-break-inside: avoid;
        }
        .barcode-image {
            max-width: 45mm;
            min-height: 15mm;
            max-height: 20mm;
            width: auto;
            height: auto;
            margin-bottom: 2mm;
        }
        .barcode-text {
            font-size: {{ $labelSize['font_size'] }}px;
            margin-top: 2px;
            word-break: break-all;
            font-weight: bold;
        }
        .barcode-text.small {
            font-size: {{ $labelSize['font_size'] - 2 }}px;
        }
        .barcode-text.medium {
            font-size: {{ $labelSize['font_size'] }}px;
        }
        .barcode-text.large {
            font-size: {{ $labelSize['font_size'] + 2 }}px;
        }
        .price-text {
            font-size: {{ $labelSize['font_size'] - 2 }}px;
            color: #333;
            margin-top: 1px;
        }
        .product-name-text {
            font-size: {{ $labelSize['font_size'] - 3 }}px;
            color: #666;
            margin-top: 1px;
            line-height: 1.2;
            word-break: break-word;
        }
        .product-name {
            font-size: 8px;
            margin-top: 1mm;
            font-weight: normal;
            color: #000;
            word-wrap: break-word;
            line-height: 1.1;
            max-height: 6mm;
            overflow: hidden;
        }
        .barcode-number {
            font-size: 10px;
            color: #000;
            margin-top: 1mm;
            font-family: monospace;
            font-weight: bold;
        }
        @media print {
            @page {
                margin: 0;
                size: 50mm 30mm;
            }
            body { 
                padding: 0 !important; 
                margin: 0 !important;
                background: white !important;
            }
            .barcode-container { 
                gap: 0 !important; 
                margin: 0 !important;
                padding: 0 !important;
            }
            .barcode-item { 
                border: 1px solid #000 !important; 
                margin: 0 !important;
                padding: 2px !important;
                background: white !important;
                page-break-after: always;
                page-break-inside: avoid;
                width: 50mm !important;
                height: 30mm !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: center !important;
                align-items: center !important;
            }
            .barcode-item:last-child {
                page-break-after: avoid;
            }
            .main-product { 
                border: 1px solid #000 !important; 
                background-color: white !important;
            }
            .variant-product { 
                border: 1px solid #000 !important;
                background-color: white !important;
            }
        }
        .print-button {
            position: fixed;
            top: 10px;
            right: 10px;
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
        }
        @media print {
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">Yazdır</button>
    
    @for($i = 0; $i < $quantity; $i++)
        <div class="barcode-container">
            <!-- Barkod görseli -->
            @if(isset($barcodeImageUrl) && $barcodeImageUrl)
                <img src="{{ $barcodeImageUrl }}" alt="Barkod" class="barcode-image" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
            @endif
            
            <!-- Barkod görseli yoksa veya yüklenemezse fallback -->
            <div class="barcode-fallback" style="font-family: monospace; font-size: {{ $labelSize['font_size'] }}px; font-weight: bold; text-align: center; padding: 5px; border: 1px solid #000; background: #f8f9fa; display: {{ isset($barcodeImageUrl) && $barcodeImageUrl ? 'none' : 'block' }};">
                {{ $barcode->barcode }}
            </div>
            
            <!-- Barkod numarası -->
            @if($showBarcodeNumber)
                <div class="barcode-text {{ $barcodeNumberSize }}">{{ $barcode->barcode }}</div>
            @endif
            
            @if($includeProductName && $productName)
                <!-- Ürün adı ve varyant bilgisi -->
                <div class="product-name-text">
                    {{ $productName }}
                    @if($variantInfo)
                        <br>{{ $variantInfo }}
                    @endif
                </div>
            @endif
            
            @if($includePrice)
                <!-- Fiyat bilgisi (eğer varsa) -->
                <div class="price-text">
                    @if($barcode->product_type === 'product')
                        {{ number_format($productPrice ?? 0, 2) }} ₺
                    @else
                        {{ number_format($variantPrice ?? 0, 2) }} ₺
                    @endif
                </div>
            @endif
        </div>
    @endfor
</body>
</html> 