@extends('layouts.app')

@section('title', 'Katalog Listesi')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Katalog Listesi</h2>
        <div>
            <a href="{{ route('shopier.products.grouped') }}" class="btn btn-secondary me-2">
                <i class="bi bi-collection"></i> Gruplandırılmış Liste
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

    <div class="card">
        <div class="card-body">
            <!-- Pagination Bilgileri -->
            @if($pagination->total() > 0)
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
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Ürün</th>
                            <th>Fiyat</th>
                            <th>Stok/Varyant</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productsFromApi as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        @if(isset($product['media']) && count($product['media']) > 0)
                                            <img class="rounded-circle me-3" src="{{ $product['media'][0]['url'] }}" alt="{{ $product['title'] }}" style="width: 40px; height: 40px; object-fit: cover;">
                                        @else
                                            <div class="rounded-circle bg-secondary me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="bi bi-image text-white"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold">{{ $product['title'] }}</div>
                                            <small class="text-muted">ID: {{ $product['id'] }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $price = $product['priceData']['discountedPrice'] ?? $product['priceData']['price'] ?? 0;
                                        $originalPrice = $product['priceData']['price'] ?? 0;
                                        $currency = $product['priceData']['currency'] ?? 'TRY';
                                        $hasDiscount = isset($product['priceData']['discountedPrice']) && $product['priceData']['discountedPrice'] < $originalPrice;
                                    @endphp
                                    <div>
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
                                    </div>
                                </td>
                                <td>
                                    @if(!empty($product['variants']))
                                        <div class="small">
                                            <span class="badge bg-warning">Varyantlı Ürün</span>
                                            <br>
                                            <small class="text-muted">
                                                {{ count($product['variants']) }} varyant
                                            </small>
                                        </div>
                                    @else
                                        <span class="badge bg-info">{{ $product['stockQuantity'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if(!empty($product['variants']))
                                        <span class="badge bg-warning">Varyantlı</span>
                                    @elseif(($product['stockStatus'] ?? 'outOfStock') === 'inStock')
                                        <span class="badge bg-success">Stokta</span>
                                    @else
                                        <span class="badge bg-danger">Stokta Yok</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                 
                                        <a href="{{ route('shopier.products.add-variant', $product['id']) }}" 
                                           class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-plus-circle"></i> Varyant Ekle
                                        </a>
                                        <form action="{{ route('shopier.products.destroy', $product['id']) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Bu ürünü silmek istediğinizden emin misiniz?')">
                                                <i class="bi bi-trash"></i> Sil
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">
                                    <i class="bi bi-inbox display-4"></i>
                                    <p class="mt-2">Ürün bulunamadı.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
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
                            Toplam {{ $pagination->total() }} ürün
                        </small>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection 