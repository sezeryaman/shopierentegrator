@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">

    <form action="{{ route('orders.store') }}" method="POST" id="orderForm">
        @csrf
        <div class="row">
            <div class="col-md-8">
                <!-- Sipariş Bilgileri -->
                <div class="card mb-4">
                    <div class="card-header">Sipariş Bilgileri</div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label for="order_type" class="form-label">Sipariş Türü</label>
                                <select name="order_type" id="order_type" class="form-select" required>
                                    <option value="store">Mağaza</option>
                                    <option value="internet">İnternet</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Durum</label>
                                <select name="status" id="status" class="form-select" required>
                                    <option value="unfulfilled">Bekliyor</option>
                                    <option value="fulfilled" selected>Tamamlandı</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="is_paid" class="form-label">Ödeme Alındı mı?</label>
                                <select name="is_paid" id="is_paid" class="form-select" onchange="togglePaymentMethod()">
                                    <option value="1" selected>Evet</option>
                                    <option value="0">Hayır</option>
                                </select>
                            </div>
                            <div class="col-md-3" style="display: none;">
                                <label for="currency" class="form-label">Para Birimi</label>
                                <select name="currency" id="currency" class="form-select" required>
                                    <option value="TRY" selected>TRY (₺)</option>
                                    <option value="USD">USD ($)</option>
                                    <option value="EUR">EUR (€)</option>
                                </select>
                            </div>
                            <!-- Ödeme yöntemi seçimi kaldırıldı; ödeme kırılımı alanları kullanılacak -->
                        </div>
                        <div class="row mb-3" id="payment_method_row" style="display: none;">
                            <div class="col-md-6" id="source_col" style="display: none;">
                                <label for="source" class="form-label">Satış Konumu</label>
                                <select name="source" id="source" class="form-select">
                                    <option value="">Seçiniz</option>
                                    <option value="internet_sitesi">İnternet Sitesi</option>
                                    <option value="instagram">İnstagram</option>
                                    <option value="facebook">Facebook</option>
                                    <option value="diger">Diğer</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="customer_first_name" class="form-label">İsim</label>
                                <input type="text" name="customer_first_name" id="customer_first_name" class="form-control" >
                            </div>
                            <div class="col-md-4">
                                <label for="customer_last_name" class="form-label">Soyisim</label>
                                <input type="text" name="customer_last_name" id="customer_last_name" class="form-control" >
                            </div>
                            <div class="col-md-4">
                                <label for="customer_phone" class="form-label">Telefon</label>
                                <input type="text" name="customer_phone" id="customer_phone" class="form-control" >
                            </div>
                            <div class="col-md-4" style="display: none;">
                                <label for="customer_tc_no" class="form-label">TC Kimlik No</label>
                                <input type="text" name="customer_tc_no" id="customer_tc_no" class="form-control" maxlength="11">
                            </div>
                        </div>
                        <div class="row mb-3" style="display: none;">
                            <div class="col-md-6">
                                <label for="customer_email" class="form-label">Email</label>
                                <input type="email" name="customer_email" id="customer_email" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="shipping_city" class="form-label">Şehir</label>
                                <input type="text" name="shipping_city" id="shipping_city" class="form-control">
                            </div>
                        </div>
                        <div class="row mb-3" >
                            <div class="col-md-6" style="display: none;">
                                <label for="shipping_district" class="form-label">İlçe</label>
                                <input type="text" name="shipping_district" id="shipping_district" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="shipping_address" class="form-label">Adres</label>
                                <textarea name="shipping_address" id="shipping_address" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="note" class="form-label">Not</label>
                                <textarea name="note" id="note" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Ürün Seçimi -->
                <div class="card mb-4">
                    <div class="card-header">Ürün Seçimi</div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="barcode_search" class="form-label">Barcode Ara</label>
                                <input type="text" id="barcode_search" class="form-control" placeholder="Barcode okuyucudan okutun veya 13 haneli numarayı girin..." autofocus onkeyup="handleBarcodeKeyUp(event)" oninput="handleBarcodeInput(event)">
                            </div>
                        </div>

                        <div id="barcode_results" class="mb-3"></div>
                    </div>
                </div>

                <!-- Sepet -->
                <div class="card mb-4">
                    <div class="card-header">Sepet</div>
                    <div class="card-body">
                        <div id="cart_items">
                            <p class="text-muted">Henüz ürün eklenmedi.</p>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Toplam:</strong>
                            <strong id="cart_total">0.00 TL</strong>
                        </div>
                        <div class="mt-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-12">
                                    <label class="form-label mb-1">Ödeme Kırılımı</label>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-coins"></i></span>
                                        <input type="number" step="0.01" min="0" name="crash" id="crash" class="form-control" placeholder="Nakit" value="0">
                                        <button type="button" class="btn btn-outline-secondary" title="Toplama eşitle" onclick="setPaymentToTotal('crash')">
                                            <i class="fas fa-equals"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-credit-card"></i></span>
                                        <input type="number" step="0.01" min="0" name="credit_card" id="credit_card" class="form-control" placeholder="Kredi Kartı" value="0">
                                        <button type="button" class="btn btn-outline-secondary" title="Toplama eşitle" onclick="setPaymentToTotal('credit_card')">
                                            <i class="fas fa-equals"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-university"></i></span>
                                        <input type="number" step="0.01" min="0" name="bank_transfer" id="bank_transfer" class="form-control" placeholder="Havale/EFT" value="0">
                                        <button type="button" class="btn btn-outline-secondary" title="Toplama eşitle" onclick="setPaymentToTotal('bank_transfer')">
                                            <i class="fas fa-equals"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="selected_items" id="selected_items" value="[]">
                    </div>
                </div>

                <!-- Kaydet Butonu -->
                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-success w-100" id="saveBtn" disabled>Kaydet</button>
                        <a href="{{ route('orders.index') }}" class="btn btn-secondary w-100 mt-2">İptal</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let cart = [];
let cartTotalNumeric = 0;

function handleBarcodeKeyUp(event) {
    if (event.key === 'Enter') {
        searchBarcode();
    }
}

function handleBarcodeInput(event) {
    const barcode = event.target.value.trim();

    // 13 karakterli sayı girildiğinde otomatik ara
    if (barcode.length === 13 && /^\d{13}$/.test(barcode)) {
        console.log('13 karakterli barcode tespit edildi, otomatik arama başlatılıyor:', barcode);
        // Barcode scanner'ın tüm karakterleri girmesini beklemek için küçük bir gecikme
        setTimeout(() => {
            searchBarcode();
        }, 100);
    }
}

async function searchBarcode() {
    console.log('searchBarcode fonksiyonu çağrıldı');

    const barcodeInput = document.getElementById('barcode_search');
    const barcode = barcodeInput.value.trim();

    console.log('Barcode arama başladı:', barcode);

    if (!barcode) {
        alert('Lütfen bir barcode numarası girin.');
        return;
    }

    // Loading göster
    const resultsContainer = document.getElementById('barcode_results');
    resultsContainer.innerHTML = '<div class="text-center"><div class="spinner-border spinner-border-sm" role="status"></div> Aranıyor...</div>';

    try {
        console.log('AJAX isteği gönderiliyor...');

        // CSRF token'ı al
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        console.log('CSRF Token:', csrfToken);

        // AJAX ile barcode ara
        const response = await fetch('{{ route("orders.search-barcode") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({ barcode: barcode })
        });

        console.log('Response status:', response.status);

        const data = await response.json();
        console.log('AJAX data alındı:', data);

        if (!response.ok || !data.success) {
            console.log('Barcode bulunamadı:', data.error);
            resultsContainer.innerHTML = '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>' + (data.error || 'Bilinmeyen hata') + '</div>';
            return;
        }

        if (Array.isArray(data.results)) {
            displayBarcodeResults(data.results);
        } else {
            displayBarcodeResult(data.barcode, data.product);
        }
        document.getElementById('barcode_search').value = '';
    } catch (error) {
        console.error('Barcode arama hatası:', error);
        resultsContainer.innerHTML = '<div class="alert alert-danger">Arama sırasında hata oluştu: ' + error.message + '</div>';
    }
}

function displayBarcodeResults(results) {
    const container = document.getElementById('barcode_results');
    if (!results.length) {
        container.innerHTML = '<div class="alert alert-warning">Eşleşen ürün bulunamadı.</div>';
        return;
    }

    // Eğer sadece 1 ürün bulunduysa ve stok > 1 ise otomatik sepete ekle
    if (results.length === 1) {
        const { barcode, product, stock } = results[0];

        // Shopier API'den fiyatları al
        let originalPrice = product.priceData ? parseFloat(product.priceData.price) : parseFloat(product.price);
        let price = (product.priceData && product.priceData.discountedPrice && parseFloat(product.priceData.discountedPrice) < parseFloat(product.priceData.price))
            ? parseFloat(product.priceData.discountedPrice)
            : originalPrice;
        let currency = (product.priceData && product.priceData.currency) ? product.priceData.currency : (product.currency || 'TL');

        // Varyant bilgilerini oluştur
        let variantInfo = '';
        if (barcode.product_type === 'variant') {
            // Varyant ID'sini parçala
            const variationParts = barcode.variation_id.split('_');
            if (variationParts.length === 2) {
                const variationId = variationParts[0];
                const selectionId = variationParts[1];

                // Varyantları kontrol et
                if (product.variants && product.variants.length > 0) {
                    for (const variant of product.variants) {
                        const variantVariationId = variant.variationId?.[0] || variant.variationId;
                        const variantSelectionId = variant.selectionId?.[0] || variant.selectionId;

                        if (variantVariationId === variationId && variantSelectionId === selectionId) {
                            if (variant.variationTitle && variant.selectionTitle) {
                                variantInfo = ' - ' + variant.variationTitle + ' / ' + variant.selectionTitle;
                            } else if (variant.variationTitle) {
                                variantInfo = ' - ' + variant.variationTitle;
                            } else if (variant.selectionTitle) {
                                variantInfo = ' - ' + variant.selectionTitle;
                            }
                            break;
                        }
                    }
                }
            }
        }

        // Eğer stok > 1 ise otomatik sepete ekle
        if (stock > 1) {
            console.log('Tek ürün bulundu ve stok > 1, otomatik sepete ekleniyor:', product.title);

            // Ürün görselini al - Shopier API yapısına göre
            const productImage = product.media && product.media.length > 0 ? product.media[0].url :
                                product.images && product.images.length > 0 ? product.images[0] :
                                product.image || product.thumbnail || null;

            // Otomatik sepete ekle
            addToCartWithStock(
                barcode.barcode,
                (product.title || 'Ürün') + variantInfo,
                price,
                originalPrice,
                stock,
                productImage
            );

            // Başarı mesajı göster - SweetAlert2 ile
            Swal.fire({
                icon: 'success',
                title: 'Ürün Sepete Eklendi!',
                html: `
                    <strong>${(product.title || 'Ürün') + variantInfo}</strong><br>
                    <small class="text-muted">Barcode: ${barcode.barcode} | Stok: ${stock} adet</small>
                `,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
                toast: true,
                position: 'top-end'
            });

            // Container'ı temizle
            container.innerHTML = '';

            return;
        }
    }

    // Birden fazla ürün bulunduysa veya stok <= 1 ise normal listeyi göster
    let html = '';
    results.forEach(({ barcode, product, stock }, idx) => {
        // Shopier API'den fiyatları al
        let originalPrice = product.priceData ? parseFloat(product.priceData.price) : parseFloat(product.price);
        let price = (product.priceData && product.priceData.discountedPrice && parseFloat(product.priceData.discountedPrice) < parseFloat(product.priceData.price))
            ? parseFloat(product.priceData.discountedPrice)
            : originalPrice;
        let currency = (product.priceData && product.priceData.currency) ? product.priceData.currency : (product.currency || 'TL');

        // Varyant bilgilerini oluştur
        let variantInfo = '';
        let variantDetails = '';
        if (barcode.product_type === 'variant') {
            // Varyant ID'sini parçala
            const variationParts = barcode.variation_id.split('_');
            if (variationParts.length === 2) {
                const variationId = variationParts[0];
                const selectionId = variationParts[1];

                // Varyantları kontrol et
                if (product.variants && product.variants.length > 0) {
                    for (const variant of product.variants) {
                        const variantVariationId = variant.variationId?.[0] || variant.variationId;
                        const variantSelectionId = variant.selectionId?.[0] || variant.selectionId;

                        if (variantVariationId === variationId && variantSelectionId === selectionId) {
                            if (variant.variationTitle && variant.selectionTitle) {
                                variantInfo = ' - ' + variant.variationTitle + ' / ' + variant.selectionTitle;
                            } else if (variant.variationTitle) {
                                variantInfo = ' - ' + variant.variationTitle;
                            } else if (variant.selectionTitle) {
                                variantInfo = ' - ' + variant.selectionTitle;
                            }
                            variantDetails = `<br><strong>Varyant ID:</strong> ${barcode.variation_id}`;
                            break;
                        }
                    }
                }
            }
        }

        const stockColor = stock > 0 ? 'text-success' : 'text-danger';
        const stockText = stock > 0 ? `${stock} adet` : 'Stokta yok';

        html += `<div class="card mb-2">
            <div class="card-body">
                <h6 class="card-title">Bulunan Ürün #${idx+1}</h6>
                <div class="mb-2">
                    <strong>Barcode:</strong> <span style="text-transform:lowercase;">${barcode.barcode}</span><br>
                    <strong>Ürün Adı:</strong> <span style="text-transform:uppercase;">${product.title || 'Bilinmiyor'}${variantInfo}</span><br>
                    <strong>Fiyat:</strong> ${price} ${currency}<br>

                    <strong>Stok:</strong> <span class="${stockColor}">${stockText}</span><br>

                </div>
                <button type="button" class="btn btn-success btn-sm add-to-cart-btn"
                        data-barcode="${barcode.barcode}"
                        data-product-title="${(product.title || 'Ürün') + variantInfo}"
                        data-price="${price}"
                        data-original-price="${originalPrice}"
                        data-stock="${stock}"
                        data-product-image="${product.media && product.media.length > 0 ? product.media[0].url : (product.images && product.images.length > 0 ? product.images[0] : (product.image || product.thumbnail || ''))}"
                        ${stock <= 0 ? 'disabled' : ''}>Sepete Ekle</button>
            </div>
        </div>`;
    });
    container.innerHTML = html;
}

function displayBarcodeResult(barcodeRecord, productData) {
    const container = document.getElementById('barcode_results');

    console.log('Product data:', productData);

    // Shopier API'den fiyatları al
    let originalPrice = productData.priceData ? parseFloat(productData.priceData.price) : parseFloat(productData.price);
    let price = (productData.priceData && productData.priceData.discountedPrice && parseFloat(productData.priceData.discountedPrice) < parseFloat(productData.priceData.price))
        ? parseFloat(productData.priceData.discountedPrice)
        : originalPrice;
    let currency = (productData.priceData && productData.priceData.currency) ? productData.priceData.currency : (productData.currency || 'TL');

    console.log('Extracted price:', price, 'Currency:', currency);

    // Varyant bilgilerini oluştur
    let variantInfo = '';
    let variantDetails = '';
    if (barcodeRecord.product_type === 'variant') {
        // Varyant ID'sini parçala
        const variationParts = barcodeRecord.variation_id.split('_');
        if (variationParts.length === 2) {
            const variationId = variationParts[0];
            const selectionId = variationParts[1];

            // Varyantları kontrol et
            if (productData.variants && productData.variants.length > 0) {
                for (const variant of productData.variants) {
                    const variantVariationId = variant.variationId?.[0] || variant.variationId;
                    const variantSelectionId = variant.selectionId?.[0] || variant.selectionId;

                    if (variantVariationId === variationId && variantSelectionId === selectionId) {
                        if (variant.variationTitle && variant.selectionTitle) {
                            variantInfo = ' - ' + variant.variationTitle + ' / ' + variant.selectionTitle;
                        } else if (variant.variationTitle) {
                            variantInfo = ' - ' + variant.variationTitle;
                        } else if (variant.selectionTitle) {
                            variantInfo = ' - ' + variant.selectionTitle;
                        }
                        variantDetails = `<br><strong>Varyant ID:</strong> ${barcodeRecord.variation_id}`;
                        break;
                    }
                }
            }
        }
    }

    // Stok bilgisini al
    let stock = 0;
    if (barcodeRecord.product_type === 'product') {
        stock = productData.stockQuantity || 0;
    } else if (barcodeRecord.product_type === 'variant') {
        const variationParts = barcodeRecord.variation_id.split('_');
        if (variationParts.length === 2) {
            const variationId = variationParts[0];
            const selectionId = variationParts[1];

            if (productData.variants && productData.variants.length > 0) {
                for (const variant of productData.variants) {
                    const variantVariationId = variant.variationId?.[0] || variant.variationId;
                    const variantSelectionId = variant.selectionId?.[0] || variant.selectionId;

                    if (variantVariationId === variationId && variantSelectionId === selectionId) {
                        stock = variant.stockQuantity || 0;
                        break;
                    }
                }
            }
        }
    }

    // Eğer stok > 1 ise otomatik sepete ekle
    if (stock > 1) {
        console.log('Tek ürün bulundu ve stok > 1, otomatik sepete ekleniyor:', productData.title);

        // Ürün görselini al
        const productImage = productData.images && productData.images.length > 0 ? productData.images[0] :
                            productData.image || productData.thumbnail || null;

        // Otomatik sepete ekle
        addToCartWithStock(
            barcodeRecord.barcode,
            (productData.title || 'Ürün') + variantInfo,
            price,
            originalPrice,
            stock,
            productImage
        );

                    // Başarı mesajı göster - SweetAlert2 ile
            Swal.fire({
                icon: 'success',
                title: 'Ürün Sepete Eklendi!',
                html: `
                    <strong>${(productData.title || 'Ürün') + variantInfo}</strong><br>
                    <small class="text-muted"> Stok: ${stock} adet</small>
                `,
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
                toast: true,
                position: 'top-end'
            });

            // Container'ı temizle
            container.innerHTML = '';

        return;
    }

    // Stok <= 1 ise normal görünümü göster
    const stockColor = stock > 0 ? 'text-success' : 'text-danger';
    const stockText = stock > 0 ? `${stock} adet` : 'Stokta yok';

    let html = '<div class="card">';
    html += '<div class="card-body">';
    html += '<h6 class="card-title">Bulunan Ürün</h6>';
    html += '<div class="mb-2">';
    html += '<strong>Barcode:</strong> ' + barcodeRecord.barcode + '<br>';
    html += '<strong>Ürün Adı:</strong> ' + (productData.title || 'Bilinmiyor') + variantInfo + '<br>';

    html += '<strong>Fiyat:</strong> ' + price + ' ' + currency + '<br>';
     html += '<strong>Stok:</strong> <span class="' + stockColor + '">' + stockText + '</span><br>';

    html += '</div>';
    html += '<button type="button" class="btn btn-success btn-sm add-to-cart-btn" data-barcode="' + barcodeRecord.barcode + '" data-product-title="' + (productData.title || 'Ürün') + variantInfo + '" data-price="' + price + '" data-original-price="' + originalPrice + '" data-stock="' + stock + '" data-product-image="' + (productData.images && productData.images.length > 0 ? productData.images[0] : (productData.image || productData.thumbnail || '')) + '" ' + (stock <= 0 ? 'disabled' : '') + '>Sepete Ekle</button>';
    html += '</div>';
    html += '</div>';

    container.innerHTML = html;
}

function addToCartWithStock(barcode, productTitle, price, originalPrice, stock, productImage = null) {
    // Sepette var mı kontrol et
    const existingItem = cart.find(item => item.barcode === barcode);
    let newQuantity = existingItem ? existingItem.quantity + 1 : 1;
    if (stock < newQuantity) {
        alert('Yeterli stok yok!');
        return;
    }
    if (existingItem) {
        existingItem.quantity += 1;
        existingItem.total = existingItem.quantity * existingItem.price;
    } else {
        cart.push({
            barcode: barcode,
            product_title: productTitle,
            quantity: 1,
            price: parseFloat(price) || 0,
            original_price: parseFloat(originalPrice) || 0,
            total: parseFloat(price) || 0,
            stock: stock,
            product_image: productImage
        });
    }
    updateCartDisplay();
    document.getElementById('barcode_search').value = '';
    document.getElementById('barcode_results').innerHTML = '';
}

function removeFromCart(index) {
    cart.splice(index, 1);
    updateCartDisplay();
}

function updateQuantity(index, newQuantity) {
    newQuantity = parseInt(newQuantity);
    if (newQuantity < 1) return;
    const item = cart[index];
    if (item.stock !== undefined && newQuantity > item.stock) {
        alert('Yeterli stok yok! (Stok: ' + item.stock + ')');
        // Eski değere döndür
        updateCartDisplay();
        return;
    }
    item.quantity = newQuantity;
    item.total = item.quantity * item.price;
    updateCartDisplay();
}

function updatePrice(index, newPrice) {
    cart[index].price = parseFloat(newPrice);
    cart[index].total = cart[index].quantity * cart[index].price;
    updateCartDisplay();
}

function updateCartDisplay() {
    const container = document.getElementById('cart_items');
    const totalElement = document.getElementById('cart_total');
    const saveBtn = document.getElementById('saveBtn');
    const currency = document.getElementById('currency').value;

    if (cart.length === 0) {
        container.innerHTML = '<p class="text-muted">Henüz ürün eklenmedi.</p>';
        cartTotalNumeric = 0;
        totalElement.textContent = '0.00 ' + currency;
        saveBtn.disabled = true;
        return;
    }

    let html = '';
    let total = 0;

    cart.forEach((item, index) => {
        total += item.total;
        html += `
            <div class="border-bottom pb-2 mb-2">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="d-flex align-items-start gap-2 flex-grow-1">
                        ${item.product_image ? `<img src="${item.product_image}" alt="Ürün" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover;">` : '<div class="bg-light d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="bi bi-image text-muted"></i></div>'}
                        <div class="flex-grow-1">
                            <small class="text-muted">${item.barcode}</small><br>
                            <strong>${item.product_title}</strong>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${index})">×</button>
                </div>
                <div class="row mt-1">
                    <div class="col-md-3">
                        <input type="number" class="form-control form-control-sm"
                               value="${item.quantity}" min="1"
                               onchange="updateQuantity(${index}, this.value)">
                    </div>
                    <div class="col-md-3">
                        <input type="number" class="form-control form-control-sm"
                               value="${item.price}" step="0.01" min="0"
                               onchange="updatePrice(${index}, this.value)" placeholder="Fiyat">
                    </div>
                    <div class="col-md-3 text-end">
                        <small>${item.total.toFixed(2)}</small>
                    </div>
                    <div class="col-md-3 text-end">
                        <small class="text-muted">Orijinal: ${item.original_price ? item.original_price.toFixed(2) : '-'}</small>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    cartTotalNumeric = parseFloat((total || 0).toFixed(2));
    totalElement.textContent = cartTotalNumeric.toFixed(2) + ' ' + currency;
    saveBtn.disabled = false;

    // Hidden input'a seçili ürünleri ekle
    document.getElementById('selected_items').value = JSON.stringify(cart);
}

// Enter tuşu ile arama
document.getElementById('barcode_search').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        searchBarcode();
    }
});

function togglePaymentMethod() {
    const paymentMethodRow = document.getElementById('payment_method_row');
    const isPaid = document.getElementById('is_paid').value;

    if (isPaid === '1') {
        paymentMethodRow.style.display = 'block';
    } else {
        paymentMethodRow.style.display = 'none';
        // Kırılım alanlarını sıfırla
        const ids = ['crash', 'credit_card', 'bank_transfer'];
        ids.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '0.00';
        });
    }
}

document.getElementById('order_type').addEventListener('change', function() {
    const sourceCol = document.getElementById('source_col');
    if (this.value === 'internet') {
        sourceCol.style.display = 'block';
    } else {
        sourceCol.style.display = 'none';
    }
});

// Sayfa yüklendiğinde ödeme yöntemi alanının durumunu kontrol et
document.addEventListener('DOMContentLoaded', function() {
    togglePaymentMethod();

    // Barcode arama test
    console.log('Sayfa yüklendi, barcode arama test ediliyor...');
    console.log('Barcode input elementi:', document.getElementById('barcode_search'));

    // Sepete ekle butonları için event listener (delegated)
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-to-cart-btn')) {
            const barcode = e.target.getAttribute('data-barcode');
            const productTitle = e.target.getAttribute('data-product-title');
            const price = parseFloat(e.target.getAttribute('data-price'));
            const originalPrice = parseFloat(e.target.getAttribute('data-original-price'));
            const stock = parseInt(e.target.getAttribute('data-stock'));
            const productImage = e.target.getAttribute('data-product-image');

            addToCartWithStock(barcode, productTitle, price, originalPrice, stock, productImage);
        }
    });
});

// Para birimi değiştiğinde toplamı güncelle
document.getElementById('currency').addEventListener('change', function() {
    updateCartDisplay();
});

// Ödeme alanını toplam tutara eşitle
function setPaymentToTotal(fieldId) {
    // Seçili alanı toplamla doldur, diğer ikisini sıfırla
    const map = {
        crash: document.getElementById('crash'),
        credit_card: document.getElementById('credit_card'),
        bank_transfer: document.getElementById('bank_transfer')
    };
    const total = isNaN(cartTotalNumeric) ? 0 : cartTotalNumeric;
    Object.keys(map).forEach(key => {
        if (map[key]) {
            map[key].value = (key === fieldId ? total : 0).toFixed(2);
        }
    });
}

// Form submit öncesi ödeme kırılımı kontrolü
document.getElementById('orderForm').addEventListener('submit', function(e) {
    const total = isNaN(cartTotalNumeric) ? 0 : cartTotalNumeric;
    const crash = parseFloat(document.getElementById('crash')?.value || '0') || 0;
    const credit = parseFloat(document.getElementById('credit_card')?.value || '0') || 0;
    const bank = parseFloat(document.getElementById('bank_transfer')?.value || '0') || 0;
    const sum = parseFloat((crash + credit + bank).toFixed(2));
    const target = parseFloat((total).toFixed(2));

    if (Math.abs(sum - target) > 0.009) {
        e.preventDefault();
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'warning',
                title: 'Ödeme Kırılımı Hatası',
                html: `Ödeme kırılımı toplamı (<strong>${sum.toFixed(2)}</strong>) sepet toplamına (<strong>${target.toFixed(2)}</strong>) eşit olmalıdır.`,
                confirmButtonText: 'Tamam'
            });
        } else {
            alert('Ödeme kırılımı toplamı (' + sum.toFixed(2) + ') sepet toplamına (' + target.toFixed(2) + ') eşit olmalıdır.');
        }
        return false;
    }
});
</script>
@endsection
