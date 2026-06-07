@extends('layouts.app')

@section('title', 'Ürün Detayı - Shopier')

@section('content')
<div class="container-fluid">
    <!-- Barkod Numarası -->
    @if($barcode)
    <div class="alert alert-info mb-4">
        <div class="d-flex align-items-center">
            <i class="bi bi-upc-scan me-2"></i>
            <strong>Barkod Numarası:</strong>
            <span class="badge bg-primary fs-6 ms-2">{{ $barcode->barcode }}</span>
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-box"></i> Ürün Detayı
                        </h5>
                        <a href="{{ route('products.index') }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-arrow-left"></i> Geri Dön
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Temel Bilgiler</h6>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Ürün Adı</label>
                                <p class="form-control-plaintext">
                                    {{ $product['title'] ?? 'Belirtilmemiş' }}
                                    @if($selectedVariant)
                                        <br><small class="text-muted">
                                            <span class="badge bg-info">Varyant Ürün</span>
                                        </small>
                                    @endif
                                </p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Ürün ID</label>
                                <p class="form-control-plaintext">{{ $product['id'] ?? 'Belirtilmemiş' }}</p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Ürün Tipi</label>
                                <p class="form-control-plaintext">
                                    @if(($product['type'] ?? '') === 'physical')
                                        <span class="badge bg-primary">Fiziksel</span>
                                    @else
                                        <span class="badge bg-info">Dijital</span>
                                    @endif
                                </p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Stok Durumu</label>
                                <p class="form-control-plaintext">
                                    @if($selectedVariant)
                                        @if(($selectedVariant['stockStatus'] ?? '') === 'inStock')
                                            <span class="badge bg-success">Stokta</span>
                                            <br><small class="text-muted">(Varyant Durumu)</small>
                                        @else
                                            <span class="badge bg-danger">Tükendi</span>
                                            <br><small class="text-muted">(Varyant Durumu)</small>
                                        @endif
                                    @else
                                        @if(($product['stockStatus'] ?? '') === 'inStock')
                                            <span class="badge bg-success">Stokta</span>
                                        @else
                                            <span class="badge bg-danger">Tükendi</span>
                                        @endif
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Fiyat Bilgileri</h6>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Fiyat</label>
                                <p class="form-control-plaintext">
                                    @if($selectedVariant && isset($selectedVariant['priceData']))
                                        @php
                                            $price = $selectedVariant['priceData']['discountedPrice'] ?? $selectedVariant['priceData']['price'] ?? 0;
                                            $originalPrice = $selectedVariant['priceData']['price'] ?? 0;
                                            $currency = $selectedVariant['priceData']['currency'] ?? 'TRY';
                                            $hasDiscount = isset($selectedVariant['priceData']['discountedPrice']) && $selectedVariant['priceData']['discountedPrice'] < $originalPrice;
                                        @endphp
                                        @if($hasDiscount)
                                            <span class="text-decoration-line-through text-muted">
                                                {{ number_format($originalPrice, 2) }} {{ $currency }}
                                            </span>
                                            <br>
                                            <span class="fw-bold text-danger">
                                                {{ number_format($price, 2) }} {{ $currency }}
                                            </span>
                                            <span class="badge bg-danger ms-1">İndirimli</span>
                                        @else
                                            <span class="fw-bold">
                                                {{ number_format($price, 2) }} {{ $currency }}
                                            </span>
                                        @endif
                                        <br><small class="text-muted">(Varyant Fiyatı)</small>
                                    @else
                                        @php
                                            $price = $product['priceData']['discountedPrice'] ?? $product['priceData']['price'] ?? 0;
                                            $originalPrice = $product['priceData']['price'] ?? 0;
                                            $currency = $product['priceData']['currency'] ?? 'TRY';
                                            $hasDiscount = isset($product['priceData']['discountedPrice']) && $product['priceData']['discountedPrice'] < $originalPrice;
                                        @endphp
                                        @if($hasDiscount)
                                            <span class="text-decoration-line-through text-muted">
                                                {{ number_format($originalPrice, 2) }} {{ $currency }}
                                            </span>
                                            <br>
                                            <span class="fw-bold text-danger">
                                                {{ number_format($price, 2) }} {{ $currency }}
                                            </span>
                                            <span class="badge bg-danger ms-1">İndirimli</span>
                                        @else
                                            <span class="fw-bold">
                                                {{ number_format($price, 2) }} {{ $currency }}
                                            </span>
                                        @endif
                                    @endif
                                </p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Stok Miktarı</label>
                                <p class="form-control-plaintext">
                                    @if($selectedVariant)
                                        {{ $selectedVariant['stockQuantity'] ?? 0 }}
                                        <br><small class="text-muted">(Varyant Stoku)</small>
                                    @else
                                        {{ $product['stockQuantity'] ?? 0 }}
                                    @endif
                                </p>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Kargo Ödeyeni</label>
                                <p class="form-control-plaintext">
                                    @if(($product['shippingPayer'] ?? '') === 'sellerPays')
                                        <span class="badge bg-success">Satıcı Öder</span>
                                    @else
                                        <span class="badge bg-warning">Alıcı Öder</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    @if(!empty($product['description']))
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-muted mb-3">Açıklama</h6>
                            <div class="mb-3">
                                <p class="form-control-plaintext">{{ $product['description'] }}</p>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($barcode)
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-muted mb-3">Barkod Bilgileri</h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Barkod</label>
                                <p class="form-control-plaintext">
                                    <span class="badge bg-primary fs-6">{{ $barcode->barcode }}</span>
                                </p>
                            </div>
                            
                            @if($barcode->supplier)
                            <div class="mb-3">
                                <label class="form-label fw-bold">Tedarikçi</label>
                                <p class="form-control-plaintext">{{ $barcode->supplier->name }}</p>
                            </div>
                            @endif

                            @if($barcode->shipping_cost)
                            <div class="mb-3">
                                <label class="form-label fw-bold">Kargo Ücreti</label>
                                <p class="form-control-plaintext">{{ number_format($barcode->shipping_cost, 2) }} TL</p>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Hızlı İşlemler</h6>
                </div>
                <div class="card-body">
                    <!-- Düzenle Butonu -->
                    @if($barcode)
                        <a href="{{ route('products.edit', $barcode->barcode) }}" class="btn btn-warning w-100 mb-2">
                            <i class="bi bi-pencil"></i> Ürünü Düzenle
                        </a>
                    @else
                        <button type="button" class="btn btn-warning w-100 mb-2" disabled>
                            <i class="bi bi-pencil"></i> Ürünü Düzenle
                        </button>
                        <small class="text-muted d-block">Düzenleme için önce barkod atanmalı</small>
                    @endif
                    
                    @if($barcode)
                    <!-- Stok Girişi Butonu -->
                    <a style="display: none;" href="{{ route('stock.entry', ['barcode' => $barcode->barcode]) }}" class="btn btn-success w-100 mb-2">
                        <i class="bi bi-box-arrow-in-down"></i> Stok Girişi Yap
                    </a>
                    @endif
                    
                    @if(empty($product['variants']))
                        <a href="{{ route('products.add-variant', $product['id']) }}" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-plus-circle"></i> Varyant Ekle
                        </a>
                    @endif
                    
                    @if(!$barcode)
                        <!-- Barkod yoksa ve varyantsız ürünse barkod ata -->
                        @if(empty($product['variants']))
                            <a href="{{ route('barcodes.assign') }}?product_id={{ $product['id'] }}&product_type=product&title={{ urlencode($product['title']) }}" class="btn btn-success w-100 mb-2">
                                <i class="bi bi-upc-scan"></i> Barkod Ata
                            </a>
                        @endif
                    @else
                        <!-- Barkod varsa barkod yazdır -->
                        <button type="button" class="btn btn-info w-100 mb-2" onclick="printBarcode('{{ $barcode->barcode }}')">
                            <i class="bi bi-printer"></i> Barkod Yazdır
                        </button>
                    @endif
                    
                    <form action="{{ route('products.destroy', $product['id']) }}" method="POST" class="d-inline w-100">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-100" onclick="return confirm('Bu ürünü silmek istediğinizden emin misiniz?')">
                            <i class="bi bi-trash"></i> Ürünü Sil
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>



<script>
function printBarcode(barcode) {
    // Stok miktarını al
    let stockQuantity = 0;
    @if($selectedVariant)
        stockQuantity = {{ $selectedVariant['stockQuantity'] ?? 0 }};
    @else
        stockQuantity = {{ $product['stockQuantity'] ?? 0 }};
    @endif
    
    // En az 1 adet olsun
    stockQuantity = Math.max(1, stockQuantity);
    
    // Direkt yazdırma penceresi aç
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Barkod Etiketleri</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 0; 
                    padding: 0; 
                    background: white;
                }
                .barcode-container { 
                    display: flex; 
                    flex-wrap: wrap; 
                    gap: 0; 
                    justify-content: flex-start; 
                    margin: 0;
                    padding: 0;
                }
                .barcode-item { 
                    display: inline-block; 
                    margin: 0; 
                    padding: 2px; 
                    border: none; 
                    text-align: center;
                    page-break-inside: avoid;
                    width: 120px;
                    height: 80px;
                    background: white;
                    box-sizing: border-box;
                }
                .barcode-image { 
                    max-width: 45mm; 
                    min-height: 15mm;
                    max-height: 20mm;
                    width: auto;
                    height: auto;
                    margin-bottom: 2mm;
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
            </style>
        </head>
        <body>
            <div class="barcode-container">
    `);
    
    // Barkod etiketlerini oluştur
    const barcodeImageUrl = '/barcodes/generate/' + barcode;
    const productName = '{{ $product['title'] ?? $barcode->product_name ?? "Ürün" }}';
    
    for (let i = 0; i < stockQuantity; i++) {
        printWindow.document.write(`
            <div class="barcode-item">
                <img src="${barcodeImageUrl}" alt="Barkod" class="barcode-image">
                <div class="product-name">${productName}</div>
                <div class="barcode-number">${barcode}</div>
            </div>
        `);
    }
    
    printWindow.document.write(`
            </div>
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}
</script>
@endsection 