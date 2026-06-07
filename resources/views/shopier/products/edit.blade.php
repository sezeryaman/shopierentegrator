@extends('layouts.app')

@section('title', 'Ürün Düzenle')

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>{{ $product['title'] }}</h2>
        <a href="{{ route('shopier.products') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Geri Dön
        </a>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form action="{{ route('shopier.products.update', $product['id']) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <!-- Ürün Adı -->
                    <div class="col-md-6 mb-3">
                        <label for="title" class="form-label">Ürün Adı</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               value="{{ old('title', $product['title']) }}" required>
                        @error('title')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Fiyat -->
                    <div class="col-md-6 mb-3">
                        <label for="price" class="form-label">Fiyat</label>
                        <input type="number" id="price" name="price" step="0.01" class="form-control" 
                               value="{{ old('price', $product['priceData']['price'] ?? 0) }}" required>
                        @error('price')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- İndirim Durumu -->
                    <div class="col-md-6 mb-3">
                        <label for="discount" class="form-label">İndirim Durumu</label>
                        <select id="discount" name="discount" class="form-select">
                            <option value="false" {{ (old('discount', $product['priceData']['discount'] ?? false) == false) ? 'selected' : '' }}>İndirim Yok</option>
                            <option value="true" {{ (old('discount', $product['priceData']['discount'] ?? false) == true) ? 'selected' : '' }}>İndirim Var</option>
                        </select>
                        @error('discount')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- İndirimli Fiyat -->
                    <div class="col-md-6 mb-3" id="discountedPriceGroup" style="display: {{ (old('discount', $product['priceData']['discount'] ?? false) == true) ? 'block' : 'none' }};">
                        <label for="discountedPrice" class="form-label">İndirimli Fiyat</label>
                        <input type="number" id="discountedPrice" name="discountedPrice" step="0.01" class="form-control" 
                               value="{{ old('discountedPrice', $product['priceData']['discountedPrice'] ?? '') }}"
                               {{ (old('discount', $product['priceData']['discount'] ?? false) == true) ? 'required' : '' }}>
                        @error('discountedPrice')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                        <div class="form-text">İndirimli fiyat normal fiyattan düşük olmalıdır</div>
                    </div>

                    <!-- Para Birimi -->
                    <div class="col-md-6 mb-3">
                        <label for="currency" class="form-label">Para Birimi</label>
                        <select id="currency" name="currency" class="form-select">
                            <option value="TRY" {{ (old('currency', $product['priceData']['currency'] ?? 'TRY') == 'TRY') ? 'selected' : '' }}>TRY</option>
                            <option value="USD" {{ (old('currency', $product['priceData']['currency'] ?? 'TRY') == 'USD') ? 'selected' : '' }}>USD</option>
                            <option value="EUR" {{ (old('currency', $product['priceData']['currency'] ?? 'TRY') == 'EUR') ? 'selected' : '' }}>EUR</option>
                        </select>
                        @error('currency')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Kargo Ücreti -->
                    <div class="col-md-6 mb-3">
                        <label for="shippingPrice" class="form-label">Kargo Ücreti</label>
                        <input type="number" id="shippingPrice" name="shippingPrice" step="0.01" class="form-control" 
                               value="{{ old('shippingPrice', $product['priceData']['shippingPrice'] ?? 0) }}">
                        @error('shippingPrice')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row">
                    <!-- Ürün Tipi -->
                    <div class="col-md-6 mb-3">
                        <label for="type" class="form-label">Ürün Tipi</label>
                        <select id="type" name="type" class="form-select">
                            <option value="physical" {{ (old('type', $product['type'] ?? 'physical') == 'physical') ? 'selected' : '' }}>Fiziksel</option>
                            <option value="digital" {{ (old('type', $product['type'] ?? 'physical') == 'digital') ? 'selected' : '' }}>Dijital</option>
                        </select>
                        @error('type')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Stok Miktarı -->
                    <div class="col-md-6 mb-3">
                        <label for="stockQuantity" class="form-label">Stok Miktarı</label>
                        <input type="number" id="stockQuantity" name="stockQuantity" min="0" class="form-control" 
                               value="{{ old('stockQuantity', $product['stockQuantity'] ?? 0) }}" required>
                        @error('stockQuantity')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Kargo Ödeyici -->
                    <div class="col-md-6 mb-3">
                        <label for="shippingPayer" class="form-label">Kargo Ödeyici</label>
                        <select id="shippingPayer" name="shippingPayer" class="form-select">
                            <option value="sellerPays" {{ (old('shippingPayer', $product['shippingPayer'] ?? 'sellerPays') == 'sellerPays') ? 'selected' : '' }}>Satıcı Öder</option>
                            <option value="buyerPays" {{ (old('shippingPayer', $product['shippingPayer'] ?? 'sellerPays') == 'buyerPays') ? 'selected' : '' }}>Alıcı Öder</option>
                        </select>
                        @error('shippingPayer')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Özel Liste -->
                    <div class="col-md-6 mb-3">
                        <label for="customListing" class="form-label">Özel Liste</label>
                        <select id="customListing" name="customListing" class="form-select">
                            <option value="1" {{ (old('customListing', $product['customListing'] ?? false) == true) ? 'selected' : '' }}>Evet</option>
                            <option value="0" {{ (old('customListing', $product['customListing'] ?? false) == false) ? 'selected' : '' }}>Hayır</option>
                        </select>
                        @error('customListing')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Sevkiyat Süresi -->
                    <div class="col-md-6 mb-3">
                        <label for="dispatchDuration" class="form-label">Sevkiyat Süresi (Gün)</label>
                        <input type="number" id="dispatchDuration" name="dispatchDuration" min="1" class="form-control" 
                               value="{{ old('dispatchDuration', $product['dispatchDuration'] ?? 1) }}" required>
                        @error('dispatchDuration')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Açıklama -->
                <div class="mb-3">
                    <label for="description" class="form-label">Açıklama</label>
                    <textarea id="description" name="description" rows="4" class="form-control" required>{{ old('description', $product['description'] ?? '') }}</textarea>
                    @error('description')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// İndirim alanı kontrolü
document.addEventListener('DOMContentLoaded', function() {
    const discountSelect = document.getElementById('discount');
    const discountedPriceGroup = document.getElementById('discountedPriceGroup');
    const discountedPriceInput = document.getElementById('discountedPrice');
    const priceInput = document.getElementById('price');

    // İndirim durumu değiştiğinde
    discountSelect.addEventListener('change', function() {
        if (this.value === 'true') {
            discountedPriceGroup.style.display = 'block';
            discountedPriceInput.required = true;
        } else {
            discountedPriceGroup.style.display = 'none';
            discountedPriceInput.required = false;
            discountedPriceInput.value = '';
        }
    });

    // Form submit validasyonu
    document.querySelector('form').addEventListener('submit', function(e) {
        if (discountSelect.value === 'true') {
            const price = parseFloat(priceInput.value) || 0;
            const discountedPrice = parseFloat(discountedPriceInput.value) || 0;
            
            if (discountedPrice >= price) {
                e.preventDefault();
                alert('İndirimli fiyat normal fiyattan düşük olmalıdır!');
                discountedPriceInput.focus();
                return false;
            }
            
            if (discountedPrice <= 0) {
                e.preventDefault();
                alert('İndirimli fiyat 0\'dan büyük olmalıdır!');
                discountedPriceInput.focus();
                return false;
            }
        }
    });
});
</script>
@endsection 