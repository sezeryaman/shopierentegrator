@extends('layouts.app')

@section('title', 'Varyant Ekle')

@section('content')
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>{{ $product['title'] }} - Varyant Ekle</h2>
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
            <form action="{{ route('shopier.products.store-variant', $product['id']) }}" method="POST">
                @csrf

                <div class="row">
                    <!-- Varyasyon -->
                    <div class="col-md-6 mb-3">
                        <label for="variationId" class="form-label">Varyasyon</label>
                        <select id="variationId" name="variationId" class="form-select" required>
                            <option value="">Varyasyon Seçin</option>
                            @foreach($variations as $variation)
                                <option value="{{ $variation['id'] }}" {{ old('variationId') == $variation['id'] ? 'selected' : '' }}>
                                    {{ $variation['title'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('variationId')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Seçenek -->
                    <div class="col-md-6 mb-3">
                        <label for="selectionId" class="form-label">Seçenek</label>
                        <select id="selectionId" name="selectionId" class="form-select" required>
                            <option value="">Seçenek Seçin</option>
                            @foreach($selections as $selection)
                                <option value="{{ $selection['id'] }}" {{ old('selectionId') == $selection['id'] ? 'selected' : '' }}>
                                    {{ $selection['title'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('selectionId')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="row">
                    <!-- Stok Miktarı -->
                    <div class="col-md-6 mb-3">
                        <label for="stockQuantity" class="form-label">Stok Miktarı</label>
                        <input type="number" id="stockQuantity" name="stockQuantity" class="form-control" value="{{ old('stockQuantity', 0) }}" min="0" required>
                        @error('stockQuantity')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="bi bi-plus-circle"></i> Varyant Ekle
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mevcut varyantları JavaScript'e aktar
        const existingVariants = @json($product['variants'] ?? []);
        
        // Varyant seçimi değiştiğinde kontrol et
        document.getElementById('variationId').addEventListener('change', checkVariantExists);
        document.getElementById('selectionId').addEventListener('change', checkVariantExists);
        
        function checkVariantExists() {
            const variationId = document.getElementById('variationId').value;
            const selectionId = document.getElementById('selectionId').value;
            const submitBtn = document.getElementById('submitBtn');
            
            if (variationId && selectionId) {
                const newVariantKey = variationId + '_' + selectionId;
                
                // Mevcut varyantlarda ara
                const exists = existingVariants.some(variant => {
                    const variantVariationId = Array.isArray(variant.variationId) ? variant.variationId[0] : variant.variationId;
                    const variantSelectionId = Array.isArray(variant.selectionId) ? variant.selectionId[0] : variant.selectionId;
                    return (variantVariationId + '_' + variantSelectionId) === newVariantKey;
                });
                
                if (exists) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Bu Varyant Zaten Mevcut!';
                    submitBtn.className = 'btn btn-warning';
                    
                    // Uyarı mesajı göster
                    showAlert('Bu varyant zaten mevcut! Lütfen farklı bir varyasyon/seçenek kombinasyonu seçin.', 'warning');
                } else {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-plus-circle"></i> Varyant Ekle';
                    submitBtn.className = 'btn btn-primary';
                    
                    // Uyarı mesajını gizle
                    hideAlert();
                }
            }
        }
        
        function showAlert(message, type) {
            // Mevcut uyarıyı kaldır
            hideAlert();
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            // Form'dan önce ekle
            const form = document.querySelector('form');
            form.parentNode.insertBefore(alertDiv, form);
        }
        
        function hideAlert() {
            const existingAlert = document.querySelector('.alert-warning');
            if (existingAlert) {
                existingAlert.remove();
            }
        }
    </script>

    <!-- Mevcut Varyantlar -->
    @if(isset($product['variants']) && count($product['variants']) > 0)
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Mevcut Varyantlar</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Varyasyon</th>
                                <th>Seçenek</th>
                                <th>Stok</th>
                                <th>Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($product['variants'] as $variant)
                                <tr>
                                    <td>
                                        <span class="fw-bold">
                                            {{ is_array($variant['variationTitle'] ?? null) ? implode(', ', $variant['variationTitle']) : ($variant['variationTitle'] ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold">
                                            {{ is_array($variant['selectionTitle'] ?? null) ? implode(', ', $variant['selectionTitle']) : ($variant['selectionTitle'] ?? 'N/A') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">{{ $variant['stockQuantity'] ?? 0 }}</span>
                                    </td>
                                    <td>
                                        @if(($variant['stockStatus'] ?? 'outOfStock') === 'inStock')
                                            <span class="badge bg-success">Stokta</span>
                                        @else
                                            <span class="badge bg-danger">Stokta Yok</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection 