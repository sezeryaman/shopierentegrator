@extends('layouts.app')

@section('title', 'Stok Girişi - Shopier')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-box-arrow-in-down"></i> Stok Girişi
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('stock.entry.store') }}" method="POST">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="barcode" class="form-label">Barcode <span class="text-danger">*</span></label>
                                    <input type="text" 
                                           class="form-control @error('barcode') is-invalid @enderror" 
                                           id="barcode" 
                                           name="barcode" 
                                           value="{{ old('barcode', request('barcode', '')) }}" 
                                           placeholder="Barcode kodunu giriniz"
                                           required 
                                           autofocus>
                                    @error('barcode')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="supplier_id" class="form-label">Tedarikçi <span class="text-danger">*</span></label>
                                    <select class="form-select @error('supplier_id') is-invalid @enderror" 
                                            id="supplier_id" 
                                            name="supplier_id" 
                                            required>
                                        <option value="">Tedarikçi Seçiniz</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" 
                                                    {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                                {{ $supplier->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('supplier_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="quantity" class="form-label">Stok Miktarı <span class="text-danger">*</span></label>
                                    <input type="number" 
                                           class="form-control @error('quantity') is-invalid @enderror" 
                                           id="quantity" 
                                           name="quantity" 
                                           value="{{ old('quantity') }}" 
                                           min="1" 
                                           required>
                                    @error('quantity')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="unit_cost" class="form-label">Birim Alış Fiyatı <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" 
                                               class="form-control @error('unit_cost') is-invalid @enderror" 
                                               id="unit_cost" 
                                               name="unit_cost" 
                                               value="{{ old('unit_cost') }}" 
                                               step="0.01" 
                                               min="0" 
                                               required>
                                        <span class="input-group-text">₺</span>
                                        @error('unit_cost')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="movement_date" class="form-label">İşlem Tarihi <span class="text-danger">*</span></label>
                                    <input type="date" 
                                           class="form-control @error('movement_date') is-invalid @enderror" 
                                           id="movement_date" 
                                           name="movement_date" 
                                           value="{{ old('movement_date', date('Y-m-d')) }}" 
                                           required>
                                    @error('movement_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="notes" class="form-label">Notlar</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" 
                                      id="notes" 
                                      name="notes" 
                                      rows="3" 
                                      placeholder="Stok girişi hakkında notlar...">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Stok Durumu Bilgisi -->
                        <div id="stockInfo" class="alert alert-info" style="display: none;">
                            <h6><i class="bi bi-info-circle"></i> Seçilen Barcode Bilgileri</h6>
                            <div id="stockInfoContent"></div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('stock.movements') }}" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Geri Dön
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Stok Girişi Yap
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('barcode').addEventListener('input', function() {
    const barcode = this.value;
    const stockInfo = document.getElementById('stockInfo');
    const stockInfoContent = document.getElementById('stockInfoContent');
    
    if (barcode) {
        // Barcode bilgilerini al
        fetch(`/stock/status/${barcode}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    stockInfoContent.innerHTML = `<p class="text-danger">${data.error}</p>`;
                    stockInfo.style.display = 'block';
                    return;
                }
                
                let productName = data.product_title;
                if (data.variant_title) {
                    productName += ` (${data.variant_title})`;
                }

                stockInfoContent.innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Ürün Adı:</strong> ${productName}<br>
                            <strong>Barcode:</strong> ${data.barcode}<br>
                            <strong>Tip:</strong> ${data.product_type === 'product' ? 'Ana Ürün' : 'Varyant'}
                        </div>
                        <div class="col-md-6">
                            <strong>Mevcut Stok:</strong> <span class="badge bg-primary">${data.total_stock}</span><br>
                            <strong>Ortalama Maliyet:</strong> ${data.average_cost ? data.average_cost.toFixed(2) + ' ₺' : 'N/A'}<br>
                            <strong>Tedarikçi:</strong> ${data.supplier || 'Belirtilmemiş'}
                        </div>
                    </div>
                `;
                stockInfo.style.display = 'block';
            })
            .catch(error => {
                console.error('Error:', error);
                stockInfoContent.innerHTML = `<p class="text-danger">Bilgiler alınırken bir hata oluştu.</p>`;
                stockInfo.style.display = 'block';
            });
    } else {
        stockInfo.style.display = 'none';
    }
});

// Sayfa yüklendiğinde barkod inputunda veri varsa fetch işlemini tetikle
document.addEventListener('DOMContentLoaded', function() {
    const barcodeInput = document.getElementById('barcode');
    if (barcodeInput.value) {
        barcodeInput.dispatchEvent(new Event('input'));
    }
});

// Toplam maliyet hesaplama
document.getElementById('quantity').addEventListener('input', calculateTotal);
document.getElementById('unit_cost').addEventListener('input', calculateTotal);

function calculateTotal() {
    const quantity = parseFloat(document.getElementById('quantity').value) || 0;
    const unitCost = parseFloat(document.getElementById('unit_cost').value) || 0;
    const total = quantity * unitCost;
    
    // Toplam maliyet göster (isteğe bağlı)
    const totalElement = document.getElementById('totalCost');
    if (totalElement) {
        totalElement.textContent = total.toFixed(2) + ' ₺';
    }
}
</script>
@endsection 