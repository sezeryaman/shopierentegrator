@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <h2>Sipariş #{{ $order->id }} - Ürün Ekle</h2>
    <a href="{{ route('orders.show', $order->id) }}" class="btn btn-secondary mb-3">Siparişe Dön</a>
    <form action="{{ route('orders.store-line-item', $order->id) }}" method="POST">
        @csrf
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="product_title" class="form-label">Ürün Adı</label>
                <input type="text" name="product_title" id="product_title" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label for="quantity" class="form-label">Adet</label>
                <input type="number" name="quantity" id="quantity" class="form-control" min="1" value="1" required>
            </div>
            <div class="col-md-3">
                <label for="price" class="form-label">Birim Fiyat</label>
                <input type="number" step="0.01" name="price" id="price" class="form-control" min="0" required>
            </div>
            <div class="col-md-3">
                <label for="original_price" class="form-label">Orijinal Fiyat</label>
                <input type="number" step="0.01" name="original_price" id="original_price" class="form-control" min="0" required>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="product_type" class="form-label">Ürün Türü</label>
                <select name="product_type" id="product_type" class="form-select">
                    <option value="physical">Fiziksel</option>
                    <option value="digital">Dijital</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Ürün Ekle</button>
        <a href="{{ route('orders.show', $order->id) }}" class="btn btn-secondary">İptal</a>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const priceInput = document.getElementById('price');
    const originalPriceInput = document.getElementById('original_price');
    
    // Fiyat değiştiğinde orijinal fiyatı da aynı yap
    priceInput.addEventListener('input', function() {
        if (!originalPriceInput.value) {
            originalPriceInput.value = this.value;
        }
    });
    
    // Sayfa yüklendiğinde orijinal fiyatı fiyat ile aynı yap
    if (priceInput.value && !originalPriceInput.value) {
        originalPriceInput.value = priceInput.value;
    }
});
</script>
@endsection 