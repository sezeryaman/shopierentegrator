@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>İndirim Düzenle</h2>
        <a href="{{ route('discounts.show', $discount['id']) }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Geri Dön
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> 
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">İndirim Bilgileri</h5>
        </div>
        <div class="card-body">
                            <form action="{{ route('discounts.update', $discount['id'] ?? '') }}" method="POST">
                @csrf
                @method('PUT')
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="title" class="form-label">İndirim Başlığı *</label>
                            <input type="text" class="form-control" id="title" name="title" value="{{ old('title', $discount['title'] ?? '') }}" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="scope" class="form-label">Kapsam *</label>
                            <select class="form-select" id="scope" name="scope" required>
                                <option value="">Kapsam Seçin</option>
                                <option value="all" {{ old('scope', $discount['scope'] ?? '') == 'all' ? 'selected' : '' }}>Tüm Ürünler</option>
                                <option value="selectedProducts" {{ old('scope', $discount['scope'] ?? '') == 'selectedProducts' ? 'selected' : '' }}>Seçili Ürünler</option>
                                <option value="selectedCategories" {{ old('scope', $discount['scope'] ?? '') == 'selectedCategories' ? 'selected' : '' }}>Seçili Kategoriler</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="type" class="form-label">İndirim Türü *</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="">Tür Seçin</option>
                                <option value="amount" {{ old('type', $discount['type'] ?? '') == 'amount' ? 'selected' : '' }}>Tutar İndirimi</option>
                                <option value="percent" {{ old('type', $discount['type'] ?? '') == 'percent' ? 'selected' : '' }}>Yüzde İndirimi</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="requirement" class="form-label">Gereksinim Türü *</label>
                            <select class="form-select" id="requirement" name="requirement" required>
                                <option value="">Gereksinim Seçin</option>
                                <option value="amount" {{ old('requirement', $discount['requirement'] ?? '') == 'amount' ? 'selected' : '' }}>Minimum Tutar</option>
                                <option value="quantity" {{ old('requirement', $discount['requirement'] ?? '') == 'quantity' ? 'selected' : '' }}>Minimum Adet</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="currency" class="form-label">Para Birimi *</label>
                            <select class="form-select" id="currency" name="currency" required>
                                <option value="">Para Birimi Seçin</option>
                                <option value="TRY" {{ old('currency', $discount['currency'] ?? 'TRY') == 'TRY' ? 'selected' : '' }}>TRY</option>
                                <option value="USD" {{ old('currency', $discount['currency'] ?? 'TRY') == 'USD' ? 'selected' : '' }}>USD</option>
                                <option value="EUR" {{ old('currency', $discount['currency'] ?? 'TRY') == 'EUR' ? 'selected' : '' }}>EUR</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="startsAt" class="form-label">Başlangıç Tarihi *</label>
                            <input type="date" class="form-control" id="startsAt" name="startsAt" 
                                   value="{{ old('startsAt', isset($discount['startsAt']) ? \Carbon\Carbon::parse($discount['startsAt'])->format('Y-m-d') : '') }}" 
                                   min="{{ date('Y-m-d') }}" required>
                            <small class="form-text text-muted">Bugünden önceki tarih seçilemez.</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="expiresAt" class="form-label">Bitiş Tarihi *</label>
                            <input type="date" class="form-control" id="expiresAt" name="expiresAt" 
                                   value="{{ old('expiresAt', isset($discount['expiresAt']) ? \Carbon\Carbon::parse($discount['expiresAt'])->format('Y-m-d') : '') }}" 
                                   min="{{ date('Y-m-d') }}" required>
                            <small class="form-text text-muted">Bugünden önceki tarih seçilemez.</small>
                        </div>
                    </div>
                </div>

                <!-- İndirim Değeri -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3" id="amountOffGroup" style="display: none;">
                            <label for="amountOff" class="form-label">İndirim Tutarı</label>
                            <input type="number" step="0.01" class="form-control" id="amountOff" name="amountOff" value="{{ old('amountOff', $discount['amountOff'] ?? '') }}">
                        </div>
                        <div class="mb-3" id="percentOffGroup" style="display: none;">
                            <label for="percentOff" class="form-label">İndirim Yüzdesi</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" id="percentOff" name="percentOff" value="{{ old('percentOff', $discount['percentOff'] ?? '') }}">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3" id="amountMinimumGroup" style="display: none;">
                            <label for="amountMinimum" class="form-label">Minimum Tutar</label>
                            <input type="number" step="0.01" class="form-control" id="amountMinimum" name="amountMinimum" value="{{ old('amountMinimum', $discount['amountMinimum'] ?? '') }}">
                        </div>
                        <div class="mb-3" id="quantityMinimumGroup" style="display: none;">
                            <label for="quantityMinimum" class="form-label">Minimum Adet</label>
                            <input type="number" min="1" class="form-control" id="quantityMinimum" name="quantityMinimum" value="{{ old('quantityMinimum', $discount['quantityMinimum'] ?? '') }}">
                        </div>
                    </div>
                </div>

                <!-- Seçili Ürünler -->
                <div class="mb-3" id="productIdsGroup" style="display: none;">
                    <label class="form-label">Seçili Ürünler</label>
                    <select class="form-select" id="productIds" multiple></select>
                    <input type="hidden" name="productIds" id="productIdsHidden" value="{{ isset($discount['productIds']) ? implode(',', $discount['productIds']) : '' }}">
                    <textarea class="form-control mt-2" id="productIdsTextarea" rows="2" readonly>{{ isset($discount['productIds']) ? implode(', ', $discount['productIds']) : '' }}</textarea>
                    <small class="form-text text-muted">Seçtiğiniz ürünlerin ID'leri burada listelenir.</small>
                </div>

                <!-- Seçili Kategoriler -->
                <div class="mb-3" id="categoryIdsGroup" style="display: none;">
                    <label class="form-label">Seçili Kategoriler</label>
                    <select class="form-select" id="categoryIds" name="categoryIds[]" multiple>
                        @if(isset($categories) && is_array($categories))
                            @foreach($categories as $category)
                                <option value="{{ $category['id'] }}" {{ in_array($category['id'], $discount['categoryIds'] ?? []) ? 'selected' : '' }}>
                                    {{ $category['title'] }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <small class="form-text text-muted">Ctrl tuşu ile birden fazla kategori seçebilirsiniz.</small>
                    @if(!isset($categories) || !is_array($categories) || empty($categories))
                        <div class="alert alert-warning mt-2">
                            <i class="bi bi-exclamation-triangle"></i> Kategori listesi yüklenemedi. Lütfen sayfayı yenileyin.
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('discounts.show', $discount['id'] ?? '') }}" class="btn btn-secondary">İptal</a>
                    <button type="submit" class="btn btn-warning">Güncelle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('type');
    const requirementSelect = document.getElementById('requirement');
    const scopeSelect = document.getElementById('scope');
    const categoryIdsSelect = document.getElementById('categoryIds');
    const productIdsSelect = document.getElementById('productIds');
    const form = document.querySelector('form');
    
    // Form submit validasyonu
    form.addEventListener('submit', function(e) {
        const scope = scopeSelect.value;
        
        if (scope === 'selectedCategories') {
            const selectedCategories = categoryIdsSelect.selectedOptions;
            if (selectedCategories.length === 0) {
                e.preventDefault();
                alert('Seçili kategoriler kapsamı için en az bir kategori seçmelisiniz.');
                return false;
            }
        }
        
        if (scope === 'selectedProducts') {
            const selectedProducts = productIdsSelect ? productIdsSelect.selectedOptions : [];
            if (selectedProducts.length === 0) {
                e.preventDefault();
                alert('Seçili ürünler kapsamı için en az bir ürün seçmelisiniz.');
                return false;
            }
        }
    });
    
    // İndirim türü değiştiğinde
    typeSelect.addEventListener('change', function() {
        const amountOffGroup = document.getElementById('amountOffGroup');
        const percentOffGroup = document.getElementById('percentOffGroup');
        
        if (this.value === 'amount') {
            amountOffGroup.style.display = 'block';
            percentOffGroup.style.display = 'none';
        } else if (this.value === 'percent') {
            amountOffGroup.style.display = 'none';
            percentOffGroup.style.display = 'block';
        } else {
            amountOffGroup.style.display = 'none';
            percentOffGroup.style.display = 'none';
        }
    });
    
    // Gereksinim türü değiştiğinde
    requirementSelect.addEventListener('change', function() {
        const amountMinimumGroup = document.getElementById('amountMinimumGroup');
        const quantityMinimumGroup = document.getElementById('quantityMinimumGroup');
        
        if (this.value === 'amount') {
            amountMinimumGroup.style.display = 'block';
            quantityMinimumGroup.style.display = 'none';
        } else if (this.value === 'quantity') {
            amountMinimumGroup.style.display = 'none';
            quantityMinimumGroup.style.display = 'block';
        } else {
            amountMinimumGroup.style.display = 'none';
            quantityMinimumGroup.style.display = 'none';
        }
    });
    
    // Kapsam değiştiğinde
    scopeSelect.addEventListener('change', function() {
        const productIdsGroup = document.getElementById('productIdsGroup');
        const categoryIdsGroup = document.getElementById('categoryIdsGroup');
        
        if (this.value === 'selectedProducts') {
            productIdsGroup.style.display = 'block';
            categoryIdsGroup.style.display = 'none';
        } else if (this.value === 'selectedCategories') {
            productIdsGroup.style.display = 'none';
            categoryIdsGroup.style.display = 'block';
        } else {
            productIdsGroup.style.display = 'none';
            categoryIdsGroup.style.display = 'none';
        }
    });
    
    // Sayfa yüklendiğinde mevcut değerleri kontrol et
    if (typeSelect.value) {
        typeSelect.dispatchEvent(new Event('change'));
    }
    if (requirementSelect.value) {
        requirementSelect.dispatchEvent(new Event('change'));
    }
    if (scopeSelect.value) {
        scopeSelect.dispatchEvent(new Event('change'));
    }
});
</script>
@endsection 

@push('styles')
<!-- Select2 CSS is already included in main layout -->
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    function updateProductIds() {
        var ids = $('#productIds').val() || [];
        $('#productIdsHidden').val(ids.join(','));
        $('#productIdsTextarea').val(ids.join(', '));
    }

    function initProductSelect2() {
        var productSelect = $('#productIds');
        if (productSelect.length) {
            if (productSelect.hasClass('select2-hidden-accessible')) {
                productSelect.select2('destroy');
            }
            // Seçili ürünleri yükle
            var selectedProducts = [];
            @if(isset($discount['productIds']) && is_array($discount['productIds']))
                @foreach($discount['productIds'] as $productId)
                    selectedProducts.push({ id: '{{ $productId }}', text: 'Ürün ID: {{ $productId }}' });
                @endforeach
            @endif
            productSelect.select2({
                theme: 'bootstrap-5',
                placeholder: 'Ürün ara ve seç...',
                data: selectedProducts,
                ajax: {
                    url: '{{ route('discounts.products-ajax') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term,
                            page: params.page || 1
                        };
                    },
                    processResults: function (data, params) {
                        params.page = params.page || 1;
                        return {
                            results: data.results,
                            pagination: {
                                more: data.pagination.more
                            }
                        };
                    },
                    cache: true
                },
                minimumInputLength: 1
            }).on('change', updateProductIds);
            // Seçili ürünleri set et
            var ids = selectedProducts.map(function(p) { return p.id; });
            productSelect.val(ids).trigger('change');
        }
    }

    // İlk yüklemede başlat
    initProductSelect2();
    updateProductIds();

    // Kapsam değişince tekrar başlat
    $('#scope').on('change', function() {
        setTimeout(function() {
            initProductSelect2();
            updateProductIds();
        }, 100); // DOM güncellensin diye kısa gecikme
    });
});
</script>
@endpush 