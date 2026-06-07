@extends('layouts.app')

@section('title', 'Yeni Ürün Ekle - Shopier')

@section('content')
<div class="container-fluid mt-4">
<div class="row justify-content-center">
  
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-plus-circle"></i> Yeni Ürün Ekle
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('products.store') }}" method="POST" id="productForm" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="title" class="form-label">Ürün Adı <span class="text-danger">*</span></label>
                                <input type="text" 
                                       class="form-control @error('title') is-invalid @enderror" 
                                       id="title" 
                                       name="title" 
                                       value="{{ old('title') }}" 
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
                                    <option value="physical" {{ old('type') == 'physical' ? 'selected' : '' }}>Fiziksel</option>
                                    <option value="digital" {{ old('type') == 'digital' ? 'selected' : '' }}>Dijital</option>
                                </select>
                                @error('type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Açıklama <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" 
                                  name="description" 
                                  rows="4" 
                                  required>{{ old('description') }}</textarea>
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
                                           value="{{ old('price') }}" 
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
                                    <option value="false" {{ old('discount') == 'false' ? 'selected' : '' }}>İndirim Yok</option>
                                    <option value="true" {{ old('discount') == 'true' ? 'selected' : '' }}>İndirim Var</option>
                                </select>
                                @error('discount')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3" id="discountedPriceGroup" style="display: none;">
                                <label for="discountedPrice" class="form-label">İndirimli Fiyat</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('discountedPrice') is-invalid @enderror" 
                                           id="discountedPrice" 
                                           name="discountedPrice" 
                                           value="{{ old('discountedPrice') }}" 
                                           step="0.01" 
                                           min="0">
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
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="placementScore" class="form-label">Yerleşim Skoru <span class="text-danger">*</span></label>
                                <input type="number" 
                                       class="form-control @error('placementScore') is-invalid @enderror" 
                                       id="placementScore" 
                                       name="placementScore" 
                                       value="{{ old('placementScore', 0) }}" 
                                       min="0" 
                                       required>
                                @error('placementScore')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Yüksek değerler mağazada önce gösterilir</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="shippingPrice" class="form-label">Kargo Ücreti</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('shippingPrice') is-invalid @enderror" 
                                           id="shippingPrice" 
                                           name="shippingPrice" 
                                           value="{{ old('shippingPrice', 0) }}" 
                                           step="0.01" 
                                           min="0">
                                    <span class="input-group-text">₺</span>
                                    @error('shippingPrice')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="hasVariants" class="form-label">Ürün Varyantı Var mı? <span class="text-danger">*</span></label>
                                <select class="form-select @error('hasVariants') is-invalid @enderror" 
                                        id="hasVariants" 
                                        name="hasVariants" 
                                        required>
                                    <option value="">Seçiniz</option>
                                    <option value="yes" {{ old('hasVariants') == 'yes' ? 'selected' : '' }}>Evet</option>
                                    <option value="no" {{ old('hasVariants') == 'no' ? 'selected' : '' }}>Hayır</option>
                                </select>
                                @error('hasVariants')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Hayır seçilirse stok durumu "Tükendi" olur</div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="shippingPayer" class="form-label">Kargo Ödeyeni <span class="text-danger">*</span></label>
                                <select class="form-select @error('shippingPayer') is-invalid @enderror" 
                                        id="shippingPayer" 
                                        name="shippingPayer" 
                                        required>
                                    <option value="">Seçiniz</option>
                                    <option value="sellerPays" {{ old('shippingPayer') == 'sellerPays' ? 'selected' : '' }}>Satıcı Öder</option>
                                    <option value="buyerPays" {{ old('shippingPayer') == 'buyerPays' ? 'selected' : '' }}>Alıcı Öder</option>
                                </select>
                                @error('shippingPayer')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="customListing" class="form-label">Mağaza Görünümü <span class="text-danger">*</span></label>
                                <select class="form-select @error('customListing') is-invalid @enderror" 
                                        id="customListing" 
                                        name="customListing" 
                                        required>
                                    <option value="">Seçiniz</option>
                                    <option value="1" {{ old('customListing') == '1' ? 'selected' : '' }}>Özel</option>
                                    <option value="0" {{ old('customListing') == '0' ? 'selected' : '' }}>Standart</option>
                                </select>
                                @error('customListing')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label for="dispatchDuration" class="form-label">Kargo Teslim Süresi (Gün) <span class="text-danger">*</span></label>
                                <input type="number" 
                                       class="form-control @error('dispatchDuration') is-invalid @enderror" 
                                       id="dispatchDuration" 
                                       name="dispatchDuration" 
                                       value="{{ old('dispatchDuration', 1) }}" 
                                       min="1" 
                                       required>
                                @error('dispatchDuration')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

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
                                    @foreach($categories as $category)
                                        <option value="{{ $category['id'] }}" 
                                                {{ in_array($category['id'], old('categoryIds', [])) ? 'selected' : '' }}>
                                            {{ $category['title'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('categoryIds')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Ctrl (Cmd) tuşu ile çoklu seçim yapabilirsiniz</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customNote" class="form-label">Özel Not</label>
                                <textarea class="form-control @error('customNote') is-invalid @enderror" 
                                          id="customNote" 
                                          name="customNote" 
                                          rows="3" 
                                          placeholder="Alıcıdan toplanacak özel bilgiler için not alanı">{{ old('customNote') }}</textarea>
                                @error('customNote')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Alıcıdan özel bilgi toplamak için kullanılır</div>
                            </div>
                        </div>
                    </div>

                    <!-- Tedarikçi Bilgileri -->
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="supplier_id" class="form-label">Tedarikçi</label>
                                <select class="form-select @error('supplier_id') is-invalid @enderror" 
                                        id="supplier_id" 
                                        name="supplier_id">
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
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="purchase_price" class="form-label">Alış Fiyatı</label>
                                <div class="input-group">
                                    <input type="number" 
                                           class="form-control @error('purchase_price') is-invalid @enderror" 
                                           id="purchase_price" 
                                           name="purchase_price" 
                                           value="{{ old('purchase_price') }}" 
                                           step="0.01" 
                                           min="0" 
                                           placeholder="0.00">
                                    <span class="input-group-text">₺</span>
                                    @error('purchase_price')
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
                                           value="{{ old('shipping_cost') }}" 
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

                    <!-- Options Alanları -->
                    <div class="mb-4">
                        <label class="form-label">Ürün Seçenekleri</label>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Ürün için ek seçenekler ekleyebilirsiniz (renk, boyut vb.). Her seçenek için otomatik ID oluşturulur.
                        </div>
                        
                        <div id="optionsContainer">
                            <!-- Options will be added here dynamically -->
                        </div>
                        
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addOptionField()">
                            <i class="bi bi-plus"></i> Seçenek Ekle
                        </button>
                    </div>

                    <!-- Media Alanları -->
                    <div class="row mb-3">
                        <div class="col-12">
                            <label for="media" class="form-label">Ürün Resimleri <span class="text-danger">*</span></label>
                            <input type="file" name="media[]" id="media" class="form-control" multiple onchange="previewImages(event)" required>
                            <small class="form-text text-muted">Birden fazla resim seçebilirsiniz. İzin verilen formatlar: jpg, jpeg, png, webp. Maksimum dosya boyutu: 30MB.</small>
                            <div id="image-preview-container" class="mt-3 d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>

                    <div id="image-preview-container" class="mt-3 d-flex flex-wrap gap-2"></div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('products.index') }}" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Geri Dön
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Ürünü Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>
 
</div>
</div>
<script>
let mediaFieldCount = 1;
let optionFieldCount = 0;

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

    // Sayfa yüklendiğinde mevcut değeri kontrol et
    if (discountSelect.value === 'true') {
        discountedPriceGroup.style.display = 'block';
        discountedPriceInput.required = true;
    }

    // Form submit validasyonu
    document.getElementById('productForm').addEventListener('submit', function(e) {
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

function addMediaField() {
    mediaFieldCount++;
    const container = document.getElementById('mediaContainer');
    const newField = document.createElement('div');
    newField.className = 'row mb-2';
    newField.innerHTML = `
        <div class="col-md-11">
            <input type="url" 
                   class="form-control" 
                   name="media[]" 
                   placeholder="https://example.com/resim${mediaFieldCount}.jpg">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeMediaField(this)">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(newField);
}

function removeMediaField(button) {
    button.closest('.row').remove();
}

function addOptionField() {
    optionFieldCount++;
    const container = document.getElementById('optionsContainer');
    const newField = document.createElement('div');
    newField.className = 'row mb-3 p-3 border rounded';
    newField.innerHTML = `
        <div class="col-md-5">
            <label class="form-label">Seçenek Adı</label>
            <input type="text" 
                   class="form-control" 
                   name="options[${optionFieldCount}][title]" 
                   placeholder="Örn: Renk, Boyut">
        </div>
        <div class="col-md-5">
            <label class="form-label">Fiyat</label>
            <div class="input-group">
                <input type="number" 
                       class="form-control" 
                       name="options[${optionFieldCount}][price]" 
                       step="0.01" 
                       min="0" 
                       placeholder="0.00">
                <span class="input-group-text">₺</span>
            </div>
        </div>
        <div class="col-md-2">
            <label class="form-label">&nbsp;</label>
            <button type="button" class="btn btn-outline-danger btn-sm d-block" onclick="removeOptionField(this)">
                <i class="bi bi-trash"></i> Sil
            </button>
        </div>
    `;
    container.appendChild(newField);
}

function removeOptionField(button) {
    button.closest('.row').remove();
}

function previewImages(event) {
    const previewContainer = document.getElementById('image-preview-container');
    previewContainer.innerHTML = ''; // Clear previous previews
    const files = event.target.files;
    const maxSize = 2 * 1024 * 1024; // 2MB in bytes
    let hasError = false;

    if (files) {
        Array.from(files).forEach((file, index) => {
            // Dosya boyutu kontrolü
            if (file.size > maxSize) {
                alert(`Dosya "${file.name}" çok büyük. Maksimum dosya boyutu 2MB olmalıdır.`);
                hasError = true;
                return;
            }
            
            // Dosya türü kontrolü
            if (!file.type.startsWith('image/')) {
                alert(`Dosya "${file.name}" bir resim dosyası değil.`);
                hasError = true;
                return;
            }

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
        
        // Hata varsa input'u temizle
        if (hasError) {
            event.target.value = '';
            previewContainer.innerHTML = '';
        }
    }
}
</script>
@endsection 