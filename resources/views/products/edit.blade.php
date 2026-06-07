@extends('layouts.app')

@section('title', 'Ürün Düzenle - Shopier')

@section('content')
<div class="container-fluid">
    <h2>Ürünü Düzenle: {{ $product['title'] }}</h2>

    <form action="{{ route('products.update', $barcodeRecord->barcode) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-pencil"></i> Ürün Düzenle: {{ $product['title'] ?? '' }}
                </h5>
            </div>
            <div class="card-body">
                @if($barcodeRecord->product_type !== 'variant')
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="title" class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control @error('title') is-invalid @enderror" 
                                   id="title" 
                                   name="title" 
                                   value="{{ old('title', $product['title'] ?? '') }}" 
                                   required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="type" class="form-label">Ürün Tipi <span class="text-danger">*</span></label>
                            <select class="form-select @error('type') is-invalid @enderror" 
                                    id="type" 
                                    name="type" 
                                    required>
                                <option value="">Seçiniz</option>
                                <option value="physical" {{ (old('type', $product['type'] ?? '') == 'physical') ? 'selected' : '' }}>Fiziksel</option>
                                <option value="digital" {{ (old('type', $product['type'] ?? '') == 'digital') ? 'selected' : '' }}>Dijital</option>
                            </select>
                            @error('type')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Açıklama</label>
                    <textarea class="form-control @error('description') is-invalid @enderror" 
                              id="description" 
                              name="description" 
                              rows="4">{{ old('description', $product['description'] ?? '') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="price" class="form-label">Fiyat <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" 
                                       class="form-control @error('price') is-invalid @enderror" 
                                       id="price" 
                                       name="price" 
                                       value="{{ old('price', $product['priceData']['price'] ?? '') }}" 
                                       step="0.01" 
                                       min="0" 
                                       required>
                                <span class="input-group-text">₺</span>
                                @error('price')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="discount" class="form-label">İndirim Durumu</label>
                            <select class="form-select @error('discount') is-invalid @enderror" 
                                    id="discount" 
                                    name="discount">
                                <option value="false" {{ (old('discount', $product['priceData']['discount'] ?? false) == false) ? 'selected' : '' }}>İndirim Yok</option>
                                <option value="true" {{ (old('discount', $product['priceData']['discount'] ?? false) == true) ? 'selected' : '' }}>İndirim Var</option>
                            </select>
                            @error('discount')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3" id="discountedPriceGroup" style="display: {{ (old('discount', $product['priceData']['discount'] ?? false) == true) ? 'block' : 'none' }};">
                            <label for="discountedPrice" class="form-label">İndirimli Fiyat</label>
                            <div class="input-group">
                                <input type="number" 
                                       class="form-control @error('discountedPrice') is-invalid @enderror" 
                                       id="discountedPrice" 
                                       name="discountedPrice" 
                                       value="{{ old('discountedPrice', $product['priceData']['discountedPrice'] ?? '') }}" 
                                       step="0.01" 
                                       min="0"
                                       {{ (old('discount', $product['priceData']['discount'] ?? false) == true) ? 'required' : '' }}>
                                <span class="input-group-text">₺</span>
                                @error('discountedPrice')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">İndirimli fiyat normal fiyattan düşük olmalıdır</div>
                        </div>
                    </div>
                </div>

                <!-- Hidden currency field -->
                <input type="hidden" name="currency" value="TRY">
                
         

                <!-- Hidden fields for required API data -->
                <input type="hidden" name="hasVariants" value="{{ !empty($product['variants']) ? 'yes' : 'no' }}">
                <input type="hidden" name="shippingPayer" value="{{ $product['shippingPayer'] ?? 'sellerPays' }}">
                <input type="hidden" name="customListing" value="1">
                <input type="hidden" name="dispatchDuration" value="1">
                <input type="hidden" name="type" value="{{ $product['type'] ?? 'physical' }}">
                <input type="hidden" name="currency" value="TRY">
                @endif
                
                @if($barcodeRecord->product_type === 'variant')
                    <!-- Varyant düzenleme - sadece stok miktarı -->
                    <div class="alert alert-info mb-4">
                        <i class="bi bi-info-circle"></i> Bu bir varyant ürünüdür. Sadece stok miktarını düzenleyebilirsiniz.
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="stockQuantity" class="form-label">Stok Miktarı <span class="text-danger">*</span></label>
                                <input type="number" 
                                       class="form-control @error('stockQuantity') is-invalid @enderror" 
                                       id="stockQuantity" 
                                       name="stockQuantity" 
                                       value="{{ old('stockQuantity', $variantStockQuantity ?? 0) }}" 
                                       min="0" 
                                       required>
                                @error('stockQuantity')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="purchasePrice" class="form-label">Alış Fiyatı</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('purchasePrice') is-invalid @enderror" 
                                           id="purchasePrice" 
                                           name="purchasePrice" 
                                           value="{{ old('purchasePrice', $barcodeRecord->purchase_price ?? 0) }}" 
                                           step="0.01" 
                                           min="0">
                                    <span class="input-group-text">₺</span>
                                    @error('purchasePrice')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-text">Kar hesaplaması için kullanılır</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Varyant bilgileri -->
                    <div class="mb-4">
                        <h6 class="mb-3">
                            <i class="bi bi-info-circle"></i> Varyant Bilgileri
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Ürün Adı:</strong> {{ $product['title'] }}
                            </div>
                            <div class="col-md-6">
                                <strong>Varyant:</strong> {{ $barcodeRecord->product_name }}
                            </div>
                        </div>
                    </div>
                    
                    <!-- Varyant için gizli alanlar -->
                    <input type="hidden" name="title" value="{{ $product['title'] }}">
                    <input type="hidden" name="description" value="{{ $product['description'] }}">
                    <input type="hidden" name="price" value="{{ $product['priceData']['price'] }}">
                    <input type="hidden" name="discount" value="{{ $product['priceData']['discount'] ? 'true' : 'false' }}">
                    <input type="hidden" name="discountedPrice" value="{{ $product['priceData']['discountedPrice'] }}">
                    <input type="hidden" name="currency" value="TRY">
                    <input type="hidden" name="type" value="{{ $product['type'] }}">
                    <input type="hidden" name="shippingPayer" value="{{ $product['shippingPayer'] }}">
                    <input type="hidden" name="customListing" value="1">
                    <input type="hidden" name="shippingPrice" value="{{ $product['priceData']['shippingPrice'] }}">
                    <input type="hidden" name="placementScore" value="{{ $product['placementScore'] }}">
                    <input type="hidden" name="dispatchDuration" value="1">
                    <input type="hidden" name="customNote" value="{{ $product['customNote'] }}">
                    <input type="hidden" name="supplier_id" value="{{ $barcodeRecord->supplier_id }}">
                    <input type="hidden" name="shipping_cost" value="{{ $barcodeRecord->shipping_cost }}">
                    <input type="hidden" name="purchase_price" value="{{ $barcodeRecord->purchase_price }}">
                    <input type="hidden" name="categoryIds[]" value="{{ $product['categories'][0]['id'] }}">
                @else
                    <!-- Ana ürün düzenleme - tüm alanlar -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="stockQuantity" class="form-label">Stok Miktarı <span class="text-danger">*</span></label>
                                <input type="number" 
                                       class="form-control @error('stockQuantity') is-invalid @enderror" 
                                       id="stockQuantity" 
                                       name="stockQuantity" 
                                       value="{{ old('stockQuantity', $product['stockQuantity'] ?? 0) }}" 
                                       min="0" 
                                       required>
                                @error('stockQuantity')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                            
                                <label for="placementScore" class="form-label">Yerleşim Skoru <span class="text-danger">*</span></label>
                                <input type="number" 
                                       class="form-control @error('placementScore') is-invalid @enderror" 
                                       id="placementScore" 
                                       name="placementScore" 
                                       value="{{ old('placementScore', $product['placementScore'] ?? 0) }}" 
                                       min="0" 
                                       required>
                                @error('placementScore')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Yüksek değerler mağazada önce gösterilir</div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($barcodeRecord->product_type !== 'variant')
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="categoryIds" class="form-label">Kategoriler <span class="text-danger">*</span></label>
                            <select class="form-select @error('categoryIds') is-invalid @enderror" 
                                    id="categoryIds" 
                                    name="categoryIds[]" 
                                    multiple
                                    size="5"
                                    required>
                                @php
                                    $selectedCategories = old('categoryIds', collect($product['categories'] ?? [])->pluck('id')->toArray());
                                @endphp
                                @foreach($categories ?? [] as $category)
                                    <option value="{{ $category['id'] }}" 
                                            {{ in_array($category['id'], $selectedCategories) ? 'selected' : '' }}>
                                        {{ $category['title'] }}
                                    </option>
                                @endforeach
                            </select>
                            @error('categoryIds')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Ctrl tuşu ile birden fazla kategori seçebilirsiniz</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="customNote" class="form-label">Özel Not</label>
                            <textarea class="form-control @error('customNote') is-invalid @enderror" 
                                      id="customNote" 
                                      name="customNote" 
                                      rows="3" 
                                      placeholder="Ürün hakkında özel notlar...">{{ old('customNote', $product['customNote'] ?? '') }}</textarea>
                            @error('customNote')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                
                <!-- Hidden fields for required API data -->
                <input type="hidden" name="customListing" value="1">
                <input type="hidden" name="dispatchDuration" value="1">
                @endif

                @if($barcodeRecord->product_type !== 'variant')
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="supplier_id" class="form-label">Tedarikçi</label>
                            <select class="form-select @error('supplier_id') is-invalid @enderror" 
                                    id="supplier_id" 
                                    name="supplier_id">
                                <option value="">Tedarikçi Seçiniz</option>
                                @foreach($suppliers ?? [] as $supplier)
                                    <option value="{{ $supplier->id }}" 
                                            {{ (old('supplier_id', $barcodeRecord->supplier_id ?? '') == $supplier->id) ? 'selected' : '' }}>
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('supplier_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="purchase_price" class="form-label">Alış Fiyatı</label>
                            <div class="input-group">
                                <input type="number" 
                                       class="form-control @error('purchase_price') is-invalid @enderror" 
                                       id="purchasePrice" 
                                       name="purchasePrice" 
                                       value="{{ old('purchasePrice', $barcodeRecord->purchase_price ?? '') }}" 
                                       step="0.01" 
                                       min="0" 
                                       placeholder="0.00">
                                <span class="input-group-text">₺</span>
                                @error('purchasePrice')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Tedarikçiden alış fiyatı</div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="shipping_cost" class="form-label">Kargo Ücreti</label>
                            <div class="input-group">
                                <input type="number" 
                                       class="form-control @error('shipping_cost') is-invalid @enderror" 
                                       id="shipping_cost" 
                                       name="shipping_cost" 
                                       value="{{ old('shipping_cost', $barcodeRecord->shipping_cost ?? '') }}" 
                                       step="0.01" 
                                       min="0" 
                                       placeholder="0.00">
                                <span class="input-group-text">₺</span>
                                @error('shipping_cost')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">Ürün için kargo ücreti</div>
                        </div>
                    </div>
                </div>
                @endif

                @if($barcodeRecord->product_type !== 'variant')
                <!-- Mevcut Resimler -->
                <div class="mb-3">
                    <label class="form-label">Mevcut Resimler</label>
                    <div class="d-flex flex-wrap gap-2">
                        @forelse($product['media'] as $media)
                            @if($media['type'] === 'image')
                                <div class="position-relative">
                                    <img src="{{ $media['url'] }}" class="img-thumbnail" style="width: 100px; height: 100px; object-fit: cover;" alt="Ürün Resmi">
                                    <input type="hidden" name="existing_media[]" value="{{ $media['url'] }}">
                                </div>
                            @endif
                        @empty
                            <p class="text-muted">Bu ürüne ait resim bulunmamaktadır.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Yeni Resim Ekle -->
                <div class="mb-3">
                    <label for="media" class="form-label">Yeni Resim Ekle</label>
                    <input type="file" name="media[]" id="media" class="form-control" multiple onchange="previewImages(event)">
                    <small class="form-text text-muted">Mevcut resimleri korumak için bu alanı boş bırakın. Yeni resimler mevcut olanlara eklenecektir.</small>
                    <div id="image-preview-container" class="mt-3 d-flex flex-wrap gap-2"></div>
                </div>
                @endif

                <div class="d-flex justify-content-between">
                    <a href="{{ route('products.index') }}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Geri Dön
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Değişiklikleri Kaydet
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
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

    function previewImages(event) {
        const previewContainer = document.getElementById('image-preview-container');
        previewContainer.innerHTML = ''; // Clear previous previews for new files
        const files = event.target.files;

        if (files) {
            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imgWrapper = document.createElement('div');
                        imgWrapper.classList.add('position-relative');
                        
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.style.width = '100px';
                        img.style.height = '100px';
                        img.style.objectFit = 'cover';
                        img.classList.add('img-thumbnail');
                        
                        imgWrapper.appendChild(img);
                        previewContainer.appendChild(imgWrapper);
                    }
                    reader.readAsDataURL(file);
                }
            });
        }
    }
</script>
@endpush
@endsection 