@extends('layouts.app')

@section('title', 'Ürünler - Shopier')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="fas fa-box me-2"></i>Ürünler
        </h2>
        <div>
            <a href="{{ route('products.without-barcode') }}" class="btn btn-warning">
                <i class="fas fa-exclamation-triangle me-1"></i>Barkodsuz Ürünler
            </a>
        </div>
    </div>

    <!-- Filtreleme -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtreleme</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('products.index') }}" id="filterForm">
                <div class="row">
                    <div class="col-md-2">
                        <label for="barcode" class="form-label">Barkod Numarası</label>
                        <input type="text" class="form-control" id="barcode" name="barcode" 
                               value="{{ request('barcode') }}" placeholder="Barkod ara...">
                    </div>
                    <div class="col-md-2">
                        <label for="product_name" class="form-label">Ürün Adı</label>
                        <input type="text" class="form-control" id="product_name" name="product_name" 
                               value="{{ request('product_name') }}" placeholder="Ürün adı ara...">
                    </div>
                    <div class="col-md-2">
                        <label for="stock_status" class="form-label">Stok Durumu</label>
                        <select class="form-select" id="stock_status" name="stock_status">
                            <option value="">Tümü</option>
                            <option value="inStock" {{ request('stock_status') === 'inStock' ? 'selected' : '' }}>Stokta</option>
                            <option value="outOfStock" {{ request('stock_status') === 'outOfStock' ? 'selected' : '' }}>Tükendi</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="category" class="form-label">Kategori</label>
                        <select class="form-select" id="category" name="category">
                            <option value="">Tümü</option>
                            @foreach($categories ?? [] as $category)
                                <option value="{{ $category['id'] }}" {{ request('category') == $category['id'] ? 'selected' : '' }}>
                                    {{ $category['title'] ?? $category['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="min_price" class="form-label">Min. Fiyat</label>
                        <input type="number" step="0.01" class="form-control" id="min_price" name="min_price" value="{{ request('min_price') }}" placeholder="En az">
                    </div>
                    <div class="col-md-2">
                        <label for="max_price" class="form-label">Maks. Fiyat</label>
                        <input type="number" step="0.01" class="form-control" id="max_price" name="max_price" value="{{ request('max_price') }}" placeholder="En çok">
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-search me-1"></i>Filtrele
                        </button>
                        <a href="{{ route('products.index') }}" class="btn btn-secondary">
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
            @if(isset($pagination) && $pagination->total() > 0)
                <div class="row mb-3">
                    <div class="col-md-6">
                        <small class="text-muted">
                            Toplam {{ $pagination->total() }} ürün, 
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

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Görsel</th>
                            <th>Başlık</th>
                            <th>Kategori</th>
                            <th>Stok Durumu</th>
                            <th>Stok Sayısı</th>
                            <th>Fiyat</th>
                            <th>Oluşturulma Tarihi</th>
                            <th>Barkod</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productsWithBarcode as $item)
                            <tr>
                                <td>
                                    <img src="{{ $item['barcode']->image_url ?? 'https://via.placeholder.com/60' }}" alt="{{ $item['barcode']->product_name }}" width="60" class="img-thumbnail">
                                </td>
                                <td>{{ $item['barcode']->product_name }}</td>
                                <td>{{ $item['barcode']->category_name }}</td>
                                <td>
                                    @php
                                        $statusClass = $item['live_stock_status'] == 'inStock' ? 'bg-success' : 'bg-danger';
                                        $statusText = $item['live_stock_status'] == 'inStock' ? 'Stokta' : 'Tükendi';
                                    @endphp
                                    <span class="badge {{ $statusClass }}">{{ $statusText }}</span>
                                </td>
                                <td>
                                    <strong>{{ $item['live_stock_quantity'] }}</strong>
                                </td>
                                <td>
                                    @php
                                        $originalPrice = $item['live_price'];
                                        $discountedPrice = $item['live_discounted_price'];
                                        $hasDiscount = $discountedPrice && $discountedPrice < $originalPrice;
                                    @endphp
                                    @if($hasDiscount)
                                        <div>
                                            <span class="text-decoration-line-through text-muted">
                                                {{ number_format($originalPrice, 2) }} ₺
                                            </span>
                                            <br>
                                            <span class="fw-bold text-danger">
                                                {{ number_format($discountedPrice, 2) }} ₺
                                            </span>
                                            <span class="badge bg-danger ms-1">İndirimli</span>
                                        </div>
                                    @else
                                        <span class="fw-bold">{{ number_format($originalPrice, 2) }} ₺</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item['barcode']->shopier_created_at)
                                        <small>{{ $item['barcode']->shopier_created_at->format('d.m.Y H:i') }}</small>
                                    @else
                                        <small class="text-muted">-</small>
                                    @endif
                                </td>
                                <td>
                                    @if($item['barcode']->barcode)
                                        <span class="badge bg-success">{{ $item['barcode']->barcode }}</span>
                                    @else
                                        <span class="badge bg-warning">Atanmamış</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('products.show', $item['barcode']->barcode) }}" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i> Görüntüle
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center">Ürün bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(isset($pagination) && $pagination->hasPages())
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
                            Toplam {{ $pagination->total() }} ürün
                        </small>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
// Filtreleme formunu yönet
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    
    // Select elementleri değiştiğinde otomatik gönder
    const selectInputs = filterForm.querySelectorAll('select');
    selectInputs.forEach(input => {
        input.addEventListener('change', function() {
            filterForm.submit();
        });
    });
    
    // Ürün adı ve barkod araması - 3 harf sonra otomatik filtreleme
    const textInputs = ['product_name', 'barcode'];
    textInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        let timeout;
        
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            
            // 3 harf sonra otomatik filtreleme
            if (this.value.length >= 3) {
                timeout = setTimeout(() => {
                    filterForm.submit();
                }, 1000); // 1 saniye bekle
            }
        });
        
        // Enter tuşuna basıldığında da filtrele
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                clearTimeout(timeout);
                filterForm.submit();
            }
        });
    });
    
    // Fiyat alanları için Enter tuşu desteği
    const priceInputs = ['min_price', 'max_price'];
    priceInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        input.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                filterForm.submit();
            }
        });
    });
});
</script>
@endsection 