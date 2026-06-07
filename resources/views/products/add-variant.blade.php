@extends('layouts.app')

@section('title', 'Varyant Ekle - Shopier')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-plus-square"></i> Varyant Ekle
                </h5>
            </div>
            <div class="card-body">
                <!-- Ürün Bilgileri -->
                <div class="alert alert-info mb-4">
                    <h6 class="alert-heading">
                        <i class="bi bi-info-circle"></i> Ürün Bilgileri
                    </h6>
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Ürün Adı:</strong> {{ $product['title'] }}
                        </div>
                        <div class="col-md-6">
                            <strong>Ürün ID:</strong> {{ $product['id'] }}
                        </div>
                    </div>
                    @if(isset($product['variants']) && count($product['variants']) > 0)
                        <div class="mt-2">
                            <strong>Mevcut Varyant Sayısı:</strong> {{ count($product['variants']) }}
                        </div>
                    @endif
                </div>

                <form action="{{ route('products.store-variant', $product['id']) }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="variationId" class="form-label">Varyasyon <span class="text-danger">*</span></label>
                                <select class="form-select @error('variationId') is-invalid @enderror" 
                                        id="variationId" 
                                        name="variationId" 
                                        required>
                                    <option value="">Varyasyon Seçiniz</option>
                                    @foreach($variations as $variation)
                                        <option value="{{ $variation['id'] }}" 
                                                {{ old('variationId') == $variation['id'] ? 'selected' : '' }}>
                                            {{ $variation['title'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('variationId')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Örn: Beden, Renk, Boyut vb.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="selectionId" class="form-label">Seçenek <span class="text-danger">*</span></label>
                                <select class="form-select @error('selectionId') is-invalid @enderror" 
                                        id="selectionId" 
                                        name="selectionId" 
                                        required>
                                    <option value="">Önce Varyasyon Seçiniz</option>
                                    @foreach($selections as $selection)
                                        <option value="{{ $selection['id'] }}" 
                                                data-variation-id="{{ $selection['variationId'] ?? '' }}"
                                                {{ old('selectionId') == $selection['id'] ? 'selected' : '' }}
                                                style="display: none;">
                                            {{ $selection['title'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('selectionId')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Örn: S, M, L, XL vb.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="stockQuantity" class="form-label">Stok Miktarı <span class="text-danger">*</span></label>
                                <input type="number" 
                                       class="form-control @error('stockQuantity') is-invalid @enderror" 
                                       id="stockQuantity" 
                                       name="stockQuantity" 
                                       value="{{ old('stockQuantity', 0) }}" 
                                       min="0" 
                                       required>
                                @error('stockQuantity')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Varyant için stok miktarı</div>
                            </div>
                        </div>
                    </div>

                    <!-- Seçilen Varyasyon Bilgileri -->
                    <div class="alert alert-success mb-4" id="selectedInfo" style="display: none;">
                        <h6 class="alert-heading">
                            <i class="bi bi-check-circle"></i> Seçilen Varyant Bilgileri
                        </h6>
                        <div id="selectedVariationInfo"></div>
                    </div>

                    <!-- Mevcut Varyantlar -->
                    @if(isset($product['variants']) && count($product['variants']) > 0)
                        <div class="mb-4">
                            <h6 class="mb-3">
                                <i class="bi bi-list-ul"></i> Mevcut Varyantlar
                            </h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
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
                                                <td>{{ $variant['variationTitle'][0] ?? 'N/A' }}</td>
                                                <td>{{ $variant['selectionTitle'][0] ?? 'N/A' }}</td>
                                                <td>{{ $variant['stockQuantity'] ?? 0 }}</td>
                                                <td>
                                                    @if(($variant['stockStatus'] ?? '') == 'inStock')
                                                        <span class="badge bg-success">Stokta</span>
                                                    @else
                                                        <span class="badge bg-danger">Tükendi</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('products.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Geri Dön
                        </a>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Varyant Ekle
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const variationSelect = document.getElementById('variationId');
    const selectionSelect = document.getElementById('selectionId');
    const selectedInfo = document.getElementById('selectedInfo');
    const selectedVariationInfo = document.getElementById('selectedVariationInfo');
    
    const selections = @json($selections);
    const variations = @json($variations);
    
    // Varyasyon seçildiğinde seçenekleri filtrele
    variationSelect.addEventListener('change', function() {
        const selectedVariationId = this.value;
        
        // Tüm seçenekleri gizle
        Array.from(selectionSelect.options).forEach(option => {
            option.style.display = 'none';
        });
        
        // Seçilen varyasyona ait seçenekleri göster
        Array.from(selectionSelect.options).forEach(option => {
            if (option.value === '') {
                option.style.display = 'block';
                option.textContent = 'Seçenek Seçiniz';
            } else if (option.dataset.variationId === selectedVariationId) {
                option.style.display = 'block';
            }
        });
        
        // Seçenek seçimini sıfırla
        selectionSelect.value = '';
        
        // Seçilen varyasyon bilgilerini göster
        if (selectedVariationId) {
            const variation = variations.find(v => v.id === selectedVariationId);
            if (variation) {
                selectedVariationInfo.innerHTML = `
                    <strong>Varyasyon:</strong> ${variation.title}<br>
                    <strong>Seçenekler:</strong> ${selections.filter(s => s.variationId === selectedVariationId).map(s => s.title).join(', ')}
                `;
                selectedInfo.style.display = 'block';
            }
        } else {
            selectedInfo.style.display = 'none';
        }
    });
    
    // Seçenek seçildiğinde bilgileri güncelle
    selectionSelect.addEventListener('change', function() {
        const selectedVariationId = variationSelect.value;
        const selectedSelectionId = this.value;
        
        if (selectedVariationId && selectedSelectionId) {
            const variation = variations.find(v => v.id === selectedVariationId);
            const selection = selections.find(s => s.id === selectedSelectionId);
            
            if (variation && selection) {
                selectedVariationInfo.innerHTML = `
                    <strong>Varyasyon:</strong> ${variation.title}<br>
                    <strong>Seçenek:</strong> ${selection.title}
                `;
                selectedInfo.style.display = 'block';
            }
        }
    });
});
</script>
@endsection 