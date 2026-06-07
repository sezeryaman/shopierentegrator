@extends('layouts.app')

@section('title', 'Gruplandırılmış Katalog Listesi')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Gruplandırılmış Katalog Listesi</h2>
        <div>
            <a href="{{ route('shopier.products') }}" class="btn btn-secondary me-2">
                <i class="bi bi-list"></i> Normal Liste
            </a>
            <a href="{{ route('products.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Yeni Katalog Ekle
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filtreleme -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtreleme</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('shopier.products.grouped') }}" id="filterForm">
                <div class="row">
                    <div class="col-md-2">
                        <label for="barcode" class="form-label">Barkod Numarası</label>
                        <input type="text" class="form-control" id="barcode" name="barcode"
                               value="{{ $request->input('barcode') }}" placeholder="Barkod ara...">
                    </div>
                    <div class="col-md-2">
                        <label for="product_name" class="form-label">Ürün Adı</label>
                        <input type="text" class="form-control" id="product_name" name="product_name"
                               value="{{ $request->input('product_name') }}" placeholder="Ürün adı ara...">
                    </div>
                    <div class="col-md-2">
                        <label for="stock_status" class="form-label">Stok Durumu</label>
                        <select class="form-select" id="stock_status" name="stock_status">
                            <option value="">Tümü</option>
                            <option value="inStock" {{ $request->input('stock_status') === 'inStock' ? 'selected' : '' }}>Stokta</option>
                            <option value="outOfStock" {{ $request->input('stock_status') === 'outOfStock' ? 'selected' : '' }}>Tükendi</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="category" class="form-label">Kategori</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Tümü</option>
                            @foreach($categories ?? [] as $category)
                                <option value="{{ $category['id'] }}" {{ $request->input('category') == $category['id'] ? 'selected' : '' }}>
                                    {{ $category['title'] ?? $category['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="min_price" class="form-label">Min. Fiyat</label>
                        <input type="number" step="0.01" class="form-control" id="min_price" name="min_price" value="{{ $request->input('min_price') }}" placeholder="En az">
                    </div>
                    <div class="col-md-2">
                        <label for="max_price" class="form-label">Maks. Fiyat</label>
                        <input type="number" step="0.01" class="form-control" id="max_price" name="max_price" value="{{ $request->input('max_price') }}" placeholder="En çok">
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i>Filtrele
                        </button>
                        <a href="{{ route('shopier.products.grouped') }}" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i>Filtreleri Temizle
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <!-- Pagination Bilgileri -->
            @if($pagination->total() > 0)
                <div class="row mb-3">
                    <div class="col-md-6">
                        <small class="text-muted">
                            Toplam {{ $pagination->total() }} ürün grubu,
                            {{ $pagination->currentPage() }}. sayfa
                            ({{ $pagination->perPage() }} ürün/sayfa)
                        </small>
                    </div>
                    <div class="col-md-6 text-end">
                        <small class="text-muted">
                            {{ $pagination->firstItem() }}-{{ $pagination->lastItem() }} arası gösteriliyor
                        </small>
                    </div>
                </div>
            @endif

            <div class="accordion" id="productsAccordion">
                @forelse($groupedProducts as $index => $group)
                    @php
                        $main = $group['main'];
                        $variants = $group['variants'];
                        $mainBarcode = $main['barcode'];
                        $accordionId = 'product-' . $index;
                    @endphp

                    <div class="accordion-item">
                        <h2 class="accordion-header" id="heading-{{ $accordionId }}">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-{{ $accordionId }}" aria-expanded="false" aria-controls="collapse-{{ $accordionId }}">
                                <div class="d-flex align-items-center w-100">
                                    <div class="d-flex align-items-center me-3">
                                        @if($mainBarcode->image_url)
                                            <img class="rounded-circle me-2" src="{{ $mainBarcode->image_url }}" alt="{{ $mainBarcode->product_name }}" style="width: 30px; height: 30px; object-fit: cover;" loading="lazy">
                                        @else
                                            <div class="rounded-circle bg-secondary me-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                                <i class="bi bi-image text-white" style="font-size: 12px;"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold">
                                                <i class="bi bi-box me-1"></i>
                                                {{ $mainBarcode->product_name ?? 'İsimsiz Ürün' }}
                                            </div>
                                            <small class="text-muted">ID: {{ $mainBarcode->product_id }}</small>
                                        </div>
                                    </div>

                                    <div class="ms-auto d-flex align-items-center">
                                        @php
                                            $price = (float) ($main['live_discounted_price'] ?? $main['live_price'] ?? 0);
                                            $originalPrice = (float) ($main['live_price'] ?? 0);
                                            $hasDiscount = $price > 0 && $price < $originalPrice;
                                        @endphp

                                        <div class="me-3">
                                            @if($hasDiscount)
                                                <span class="text-decoration-line-through text-muted small">
                                                    {{ number_format($originalPrice, 2) }} TRY
                                                </span>
                                                <br>
                                                <span class="fw-bold text-danger small">
                                                    {{ number_format($price, 2) }} TRY
                                                </span>
                                            @elseif($originalPrice > 0)
                                                <span class="fw-bold small">
                                                    {{ number_format($originalPrice, 2) }} TRY
                                                </span>
                                            @else
                                                <span class="text-muted small">Fiyat yok</span>
                                            @endif
                                        </div>

                                        <div class="me-3">
                                            @php $mainQty = $main['live_stock_quantity'] ?? 0; @endphp
                                            @if(($main['live_stock_status'] ?? 'outOfStock') === 'inStock')
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>{{ $mainQty }} adet</span>
                                            @else
                                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Tükendi</span>
                                            @endif
                                        </div>

                                        @if(count($variants) > 0)
                                            @php
                                                $totalVariants = count($variants);
                                                $totalVarQty = collect($variants)->sum('live_stock_quantity');
                                                $inStockCount = collect($variants)->where('live_stock_status', 'inStock')->count();
                                            @endphp
                                            <span class="badge {{ $inStockCount > 0 ? 'bg-info' : 'bg-secondary' }} me-2">
                                                {{ $totalVariants }} varyant
                                                @if($totalVarQty > 0)
                                                    (toplam {{ $totalVarQty }} adet)
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        </h2>

                        <div id="collapse-{{ $accordionId }}" class="accordion-collapse collapse" aria-labelledby="heading-{{ $accordionId }}" data-bs-parent="#productsAccordion">
                            <div class="accordion-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <strong>Barkod:</strong>
                                        @if($mainBarcode && $mainBarcode->barcode)
                                            <span class="badge bg-success">{{ $mainBarcode->barcode }}</span>
                                        @else
                                            <span class="badge bg-warning">Atanmamış</span>
                                        @endif
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('products.edit', $mainBarcode->barcode) }}"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil"></i> Düzenle
                                            </a>
                                            <a href="{{ route('shopier.products.add-variant', $mainBarcode->product_id) }}"
                                               class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-plus-circle"></i> Varyant Ekle
                                            </a>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-info"
                                                    onclick="printBarcodes({{ $mainBarcode->product_id }})">
                                                <i class="bi bi-printer"></i> Barkod Yazdır
                                            </button>
                                            <form action="{{ route('shopier.products.destroy', $mainBarcode->product_id) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        onclick="return confirm('Bu ürünü silmek istediğinizden emin misiniz?')">
                                                    <i class="bi bi-trash"></i> Sil
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                @if(count($variants) > 0)
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Varyant</th>
                                                    <th>Stok</th>
                                                    <th>Fiyat</th>
                                                    <th>Barkod</th>
                                                    <th>İşlemler</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($variants as $variant)
                                                    @php
                                                        $vPrice = (float) ($variant['live_discounted_price'] ?? $variant['live_price'] ?? 0);
                                                        $vOriginal = (float) ($variant['live_price'] ?? 0);
                                                        $vDiscount = $vPrice > 0 && $vPrice < $vOriginal;
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <i class="bi bi-tag me-2 text-muted"></i>
                                                                <div>
                                                                    <div class="fw-bold">
                                                                        {{ $variant['barcode']->product_name ?? 'Varyant' }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            @php $varQty = $variant['live_stock_quantity'] ?? 0; @endphp
                                                            @if(($variant['live_stock_status'] ?? 'outOfStock') === 'inStock')
                                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>{{ $varQty }} adet</span>
                                                            @else
                                                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Tükendi</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($vDiscount)
                                                                <span class="text-decoration-line-through text-muted small">{{ number_format($vOriginal, 2) }} TRY</span>
                                                                <br>
                                                                <span class="fw-bold text-danger">{{ number_format($vPrice, 2) }} TRY</span>
                                                            @elseif($vOriginal > 0)
                                                                <span class="fw-bold">{{ number_format($vOriginal, 2) }} TRY</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($variant['barcode'] && $variant['barcode']->barcode)
                                                                <code>{{ $variant['barcode']->barcode }}</code>
                                                            @else
                                                                <span class="badge bg-warning">Atanmamış</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a href="{{ route('products.edit', $variant['barcode']->barcode) }}"
                                                                   class="btn btn-sm btn-outline-primary">
                                                                    <i class="bi bi-pencil"></i> Düzenle
                                                                </a>
                                                                <a href="{{ route('products.show', $variant['barcode']->barcode) }}"
                                                                   class="btn btn-sm btn-outline-info">
                                                                    <i class="bi bi-eye"></i> Görüntüle
                                                                </a>
                                                                @if($variant['barcode'] && $variant['barcode']->barcode)
                                                                    <button type="button"
                                                                            class="btn btn-sm btn-outline-warning"
                                                                            onclick="printVariantBarcode('{{ $variant['barcode']->barcode }}', '{{ $variant['barcode']->product_name }}')">
                                                                        <i class="bi bi-printer"></i> Barkod Yazdır
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-3">
                                        <i class="bi bi-info-circle me-2"></i>
                                        Bu ürünün varyantı bulunmuyor.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-inbox display-4"></i>
                        <p class="mt-2">Ürün bulunamadı.</p>
                    </div>
                @endforelse
            </div>

            @if($pagination->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="text-muted">
                        <small>
                            Sayfa {{ $pagination->currentPage() }} / {{ $pagination->lastPage() }}
                        </small>
                    </div>
                    <div>
                        {{ $pagination->links() }}
                    </div>
                    <div class="text-muted">
                        <small>
                            Toplam {{ $pagination->total() }} ürün grubu
                        </small>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
let currentProductId = null;

function printVariantBarcode(barcode, productName) {
    // Modal oluştur
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.id = 'variantBarcodeModal';
    modal.innerHTML = `
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-printer me-2"></i>Varyant Barkod Yazdır
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Ürün Adı</label>
                        <p class="form-control-plaintext">${productName}</p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Barkod</label>
                        <p class="form-control-plaintext">${barcode}</p>
                    </div>
                    <div class="mb-3">
                        <label for="variantPrintQuantity" class="form-label">Yazdırılacak Adet <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="variantPrintQuantity" min="1" max="100" value="1">
                        <small class="text-muted">Kaç adet barkod etiketi yazdırılacak?</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                    <button type="button" class="btn btn-primary" onclick="generateVariantBarcodePDF('${barcode}', '${productName}')">
                        <i class="bi bi-printer me-2"></i>Yazdır
                    </button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    // Modal'ı göster
    const bootstrapModal = new bootstrap.Modal(modal);
    bootstrapModal.show();

    // Modal kapandığında DOM'dan sil
    modal.addEventListener('hidden.bs.modal', function () {
        modal.remove();
    });
}

function generateVariantBarcodePDF(barcode, productName) {
    const quantity = document.getElementById('variantPrintQuantity').value;

    if (!quantity || quantity < 1) {
        alert('Lütfen geçerli bir adet giriniz!');
        return;
    }

    // Modal'ı kapat
    const modal = bootstrap.Modal.getInstance(document.getElementById('variantBarcodeModal'));
    modal.hide();

    // Loading göster
    const loadingDiv = document.createElement('div');
    loadingDiv.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2">Barkodlar hazırlanıyor...</p>
        </div>
    `;
    document.body.appendChild(loadingDiv);

    // Barkod HTML'ini getir
    fetch(`/products/variant-barcode-pdf?barcode=${encodeURIComponent(barcode)}&quantity=${quantity}&product_name=${encodeURIComponent(productName)}`)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            document.body.removeChild(loadingDiv);
            if (data.success) {
                showVariantPrintPreview(data.html);
            } else {
                alert('Barkod HTML alma sırasında hata oluştu: ' + data.message);
            }
        })
        .catch(error => {
            document.body.removeChild(loadingDiv);
            console.error('Hata:', error);
            alert('Barkod HTML alma sırasında hata oluştu: ' + error.message);
        });
}

function showVariantPrintPreview(htmlContent) {
    // Önizleme modal'ı oluştur
    const previewModal = document.createElement('div');
    previewModal.className = 'modal fade';
    previewModal.id = 'variantPreviewModal';
    previewModal.innerHTML = `
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-eye me-2"></i>Varyant Barkod Yazdırma Önizlemesi
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="variantPrintPreviewContent">
                        ${htmlContent}
                    </div>
                    <style>
                        .barcode-container {
                            display: flex;
                            flex-wrap: wrap;
                            gap: 5px;
                            justify-content: flex-start;
                        }
                        .barcode-item {
                            display: inline-block;
                            margin: 2px;
                            padding: 8px;
                            border: 1px solid #000;
                            text-align: center;
                            width: 120px;
                            height: 80px;
                            background: white;
                            box-sizing: border-box;
                        }
                        .barcode-image {

                            min-height: 15mm;
                            max-height: 20mm;
                            width: 100%;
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
                    </style>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                    <button type="button" class="btn btn-primary" onclick="printVariantFromPreview()">
                        <i class="bi bi-printer me-2"></i>Yazdır
                    </button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(previewModal);

    // Modal'ı göster
    const modal = new bootstrap.Modal(previewModal, { backdrop: true, keyboard: true });
    modal.show();

    // Modal kapandığında DOM'dan sil
    previewModal.addEventListener('hidden.bs.modal', function () {
        previewModal.remove();
    });

    // Tüm görsellerin yüklenmesini bekle
    waitForVariantImagesToLoad();
}

function waitForVariantImagesToLoad() {
    const images = document.querySelectorAll('#variantPrintPreviewContent img');
    let loadedCount = 0;
    const totalImages = images.length;

    if (totalImages === 0) {
        return;
    }

    // Loading mesajı göster
    const previewContent = document.getElementById('variantPrintPreviewContent');
    const loadingDiv = document.createElement('div');
    loadingDiv.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2">Barkod görselleri yükleniyor... (0/${totalImages})</p>
        </div>
    `;
    previewContent.appendChild(loadingDiv);

    images.forEach(img => {
        if (img.complete) {
            loadedCount++;
            updateVariantLoadingProgress(loadedCount, totalImages);
        } else {
            img.addEventListener('load', () => {
                loadedCount++;
                updateVariantLoadingProgress(loadedCount, totalImages);
            });
            img.addEventListener('error', () => {
                loadedCount++;
                updateVariantLoadingProgress(loadedCount, totalImages);
            });
        }
    });
}

function updateVariantLoadingProgress(loaded, total) {
    const loadingDiv = document.querySelector('#variantPrintPreviewContent .text-center');
    if (loadingDiv) {
        loadingDiv.innerHTML = `
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2">Barkod görselleri yükleniyor... (${loaded}/${total})</p>
        `;

        if (loaded >= total) {
            setTimeout(() => {
                loadingDiv.remove();
            }, 500);
        }
    }
}

function printVariantFromPreview() {
    const previewContent = document.getElementById('variantPrintPreviewContent');
    const htmlContent = previewContent.innerHTML;

    // Modal'ı kapat
    const modal = bootstrap.Modal.getInstance(document.getElementById('variantPreviewModal'));
    modal.hide();

    // Yazdır
    printVariantBarcodeContent(htmlContent);
}

function printVariantBarcodeContent(htmlContent) {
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
                .barcode-fallback {
                    font-size: 8px;
                    color: #000;
                    font-weight: bold;
                    text-align: center;
                    padding: 3px;
                    border: 1px solid #000;
                    background: white;
                    margin-bottom: 2px;
                }
                .main-product {
                    border: 1px solid #000 !important;
                    background-color: white !important;
                }
                .variant-product {
                    border: 1px solid #000 !important;
                    background-color: white !important;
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
            ${htmlContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}

function printBarcodes(productId) {
    currentProductId = productId;

    const btn = event.currentTarget;
    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Hazırlanıyor...';

    fetch(`/products/${productId}/print-barcodes`)
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (data.success) {
                getBarcodeHtmlAndPrint();
            } else {
                alert('Hata: ' + data.message);
            }
        })
        .catch(error => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            alert('Barkod yazdırma sırasında hata oluştu.');
        });
}

function getBarcodeHtmlAndPrint() {
    if (!currentProductId) {
        alert('Ürün ID bulunamadı.');
        return;
    }

    fetch(`/products/${currentProductId}/barcode-html`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Önce önizleme göster, sonra yazdır
                showPrintPreview(data.html);
            } else {
                alert('Hata: ' + data.message);
            }
        })
        .catch(error => {
            alert('Barkod HTML alma sırasında hata oluştu.');
        });
}

function showPrintPreview(htmlContent) {
    // Önizleme modal'ı oluştur
    const previewModal = document.createElement('div');
    previewModal.className = 'modal fade';
    previewModal.id = 'previewModal';
    previewModal.innerHTML = `
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-eye me-2"></i>Barkod Yazdırma Önizlemesi
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="printPreviewContent">
                        ${htmlContent}
                    </div>
                    <style>
                        .barcode-container {
                            display: flex;
                            flex-wrap: wrap;
                            gap: 5px;
                            justify-content: flex-start;
                        }
                        .barcode-item {
                            display: inline-block;
                            margin: 2px;
                            padding: 8px;
                            border: 1px solid #000;
                            text-align: center;
                            width: 120px;
                            height: 80px;
                            background: white;
                            box-sizing: border-box;
                        }
                        .barcode-image {
                            width: 100% !important;
                            max-width: 100% !important;
                            height: auto !important;
                            min-height: auto !important;
                            max-height: none !important;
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
                        .main-product {
                            border: 2px solid #000 !important;
                            background-color: #f0f0f0 !important;
                        }
                        .variant-product {
                            border: 1px solid #000 !important;
                        }
                    </style>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                    <button type="button" class="btn btn-primary" onclick="printFromPreview()">
                        <i class="bi bi-printer me-2"></i>Yazdır
                    </button>
                </div>
            </div>
        </div>
    `;
    document.body.appendChild(previewModal);

    // Modal'ı göster (backdrop:true, keyboard:true)
    const modal = new bootstrap.Modal(previewModal, { backdrop: true, keyboard: true });
    modal.show();

    // Modal kapandığında DOM'dan sil
    previewModal.addEventListener('hidden.bs.modal', function () {
        previewModal.remove();
    });

    // Tüm görsellerin yüklenmesini bekle
    waitForImagesToLoad();
}

function waitForImagesToLoad() {
    const images = document.querySelectorAll('#printPreviewContent img');
    let loadedCount = 0;
    const totalImages = images.length;

    if (totalImages === 0) {
        // Görsel yoksa direkt yazdır
        return;
    }

    // Loading mesajı göster
    const previewContent = document.getElementById('printPreviewContent');
    const loadingDiv = document.createElement('div');
    loadingDiv.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2">Barkod görselleri yükleniyor... (0/${totalImages})</p>
        </div>
    `;
    previewContent.appendChild(loadingDiv);

    images.forEach(img => {
        if (img.complete) {
            loadedCount++;
            updateLoadingProgress(loadedCount, totalImages);
        } else {
            img.addEventListener('load', () => {
                loadedCount++;
                updateLoadingProgress(loadedCount, totalImages);
            });
            img.addEventListener('error', () => {
                loadedCount++;
                updateLoadingProgress(loadedCount, totalImages);
            });
        }
    });
}

function updateLoadingProgress(loaded, total) {
    const loadingDiv = document.querySelector('#printPreviewContent .text-center');
    if (loadingDiv) {
        loadingDiv.innerHTML = `
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Yükleniyor...</span>
            </div>
            <p class="mt-2">Barkod görselleri yükleniyor... (${loaded}/${total})</p>
        `;

        if (loaded >= total) {
            // Tüm görseller yüklendi
            setTimeout(() => {
                loadingDiv.remove();
            }, 500);
        }
    }
}

function printFromPreview() {
    const previewContent = document.getElementById('printPreviewContent');
    const htmlContent = previewContent.innerHTML;

    // Modal'ı kapat
    const modal = bootstrap.Modal.getInstance(document.getElementById('previewModal'));
    modal.hide();

    // Yazdır
    printBarcodeContent(htmlContent);
}

function printBarcodeContent(htmlContent) {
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
                .barcode-fallback {
                    font-size: 8px;
                    color: #000;
                    font-weight: bold;
                    text-align: center;
                    padding: 3px;
                    border: 1px solid #000;
                    background: white;
                    margin-bottom: 2px;
                }
                .main-product {
                    border: 1px solid #000 !important;
                    background-color: white !important;
                }
                .variant-product {
                    border: 1px solid #000 !important;
                    background-color: white !important;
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
            ${htmlContent}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
}
</script>
@endsection
