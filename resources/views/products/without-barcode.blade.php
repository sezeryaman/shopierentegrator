@extends('layouts.app')

@section('title', 'Barkodsuz Ürünler - Shopier')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Barkodsuz Ürünler</h2>
        <a href="{{ route('products.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Geri Dön
        </a>
    </div>

    @if(session('info'))
        <div class="alert alert-info">{{ session('info') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <!-- Bilgi -->
            @if(count($productsWithoutBarcode) > 0)
                <div class="row mb-3">
                    <div class="col-md-12">
                        <small class="text-muted">
                            Toplam {{ count($productsWithoutBarcode) }} barkodsuz ürün bulundu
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
                            <th>Varyant</th>
                            <th>Fiyat</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($productsWithoutBarcode as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('products.show', $item['product']['id']) }}">
                                        <img src="{{ $item['product']['media'][0]['url'] ?? 'https://via.placeholder.com/60' }}" 
                                            alt="{{ $item['product']['title'] }}" 
                                            width="60" 
                                            class="img-thumbnail">
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('products.show', $item['product']['id']) }}" class="text-decoration-none text-dark fw-bold">
                                        {{ $item['product']['title'] }}
                                    </a>
                                </td>
                                <td>
                                    @if($item['type'] === 'variant' && isset($item['variant']))
                                        <span class="badge bg-info text-dark">
                                            {{ $item['variant']['variationTitle'][0] ?? 'N/A' }}: {{ $item['variant']['selectionTitle'][0] ?? 'N/A' }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">Varyant Yok</span>
                                    @endif
                                </td>
                                <td>
                                    @if($item['type'] === 'variant' && isset($item['variant']['priceData']))
                                        @php
                                            $price = $item['variant']['priceData']['discountedPrice'] ?? $item['variant']['priceData']['price'] ?? 0;
                                            $originalPrice = $item['variant']['priceData']['price'] ?? 0;
                                            $currency = $item['variant']['priceData']['currency'] ?? 'TRY';
                                            $hasDiscount = isset($item['variant']['priceData']['discountedPrice']) && $item['variant']['priceData']['discountedPrice'] < $originalPrice;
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
                                    @else
                                        @php
                                            $price = $item['product']['priceData']['discountedPrice'] ?? $item['product']['priceData']['price'] ?? 0;
                                            $originalPrice = $item['product']['priceData']['price'] ?? 0;
                                            $currency = $item['product']['priceData']['currency'] ?? 'TRY';
                                            $hasDiscount = isset($item['product']['priceData']['discountedPrice']) && $item['product']['priceData']['discountedPrice'] < $originalPrice;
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
                                </td>
                                <td>
                                     @php
                                        $title = $item['product']['title'];
                                        $assignUrl = '';
                                        if($item['type'] === 'product') {
                                            $assignUrl = route('barcodes.assign', [
                                                'product_id' => $item['product']['id'],
                                                'product_type' => 'product',
                                                'title' => urlencode($title)
                                            ]);
                                        } elseif($item['type'] === 'variant') {
                                            $variantTitle = $item['variant']['selectionTitle'][0] ?? '';
                                            $fullTitle = $title . ' (' . $variantTitle . ')';
                                            $assignUrl = route('barcodes.assign', [
                                                'product_id' => $item['product']['id'],
                                                'product_type' => 'variant',
                                                'variation_id' => $item['variation_key'],
                                                'title' => urlencode($fullTitle)
                                            ]);
                                        }
                                    @endphp
                                    <a href="{{ $assignUrl }}" class="btn btn-sm btn-success">
                                        <i class="fas fa-plus-circle"></i> Barkod Ata
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">Barkod atanmamış ürün bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>


        </div>
    </div>
</div>
@endsection 