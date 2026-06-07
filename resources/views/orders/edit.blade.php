@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <form action="{{ route('orders.update', $order->id) }}" method="POST" id="orderForm">
        @csrf
        @method('PUT')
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
                                    <option value="store" {{ $order->order_type === 'store' ? 'selected' : '' }}>Mağaza</option>
                                    <option value="internet" {{ $order->order_type === 'internet' ? 'selected' : '' }}>İnternet</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Durum</label>
                                <select name="status" id="status" class="form-select" required>
                                    <option value="unfulfilled" {{ $order->status === 'unfulfilled' ? 'selected' : '' }}>Bekliyor</option>
                                    <option value="fulfilled" {{ $order->status === 'fulfilled' ? 'selected' : '' }}>Tamamlandı</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="is_paid" class="form-label">Ödeme Alındı mı?</label>
                                <select name="is_paid" id="is_paid" class="form-select">
                                    <option value="0" {{ !$order->is_paid ? 'selected' : '' }}>Hayır</option>
                                    <option value="1" {{ $order->is_paid ? 'selected' : '' }}>Evet</option>
                                </select>
                            </div>
                            <div class="col-md-3" style="display: none;">
                                <label for="currency" class="form-label">Para Birimi</label>
                                <select name="currency" id="currency" class="form-select" required>
                                    <option value="TRY" {{ $order->currency === 'TRY' ? 'selected' : '' }}>TRY (₺)</option>
                                    <option value="USD" {{ $order->currency === 'USD' ? 'selected' : '' }}>USD ($)</option>
                                    <option value="EUR" {{ $order->currency === 'EUR' ? 'selected' : '' }}>EUR (€)</option>
                                </select>
                            </div>
                            <!-- Ödeme yöntemi select kaldırıldı -->
                        </div>
                        <div class="row mb-3" style="display: none;">
                            <div class="col-md-6">
                                <label for="source" class="form-label">Kaynak</label>
                                <input type="text" name="source" id="source" class="form-control" value="{{ $order->source ?? '' }}" placeholder="Mağaza, İnternet, vs.">
                            </div>

                        </div>
                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label for="customer_first_name" class="form-label">İsim</label>
                                <input type="text" name="customer_first_name" id="customer_first_name" class="form-control" value="{{ $order->customer_first_name }}" >
                            </div>
                            <div class="col-md-4">
                                <label for="customer_last_name" class="form-label">Soyisim</label>
                                <input type="text" name="customer_last_name" id="customer_last_name" class="form-control" value="{{ $order->customer_last_name }}" >
                            </div>
                            <div class="col-md-4">
                                <label for="customer_phone" class="form-label">Telefon</label>
                                <input type="text" name="customer_phone" id="customer_phone" class="form-control" value="{{ $order->customer_phone }}" >
                            </div>
                            <div class="col-md-4" style="display: none;">
                                <label for="customer_tc_no" class="form-label">TC Kimlik No</label>
                                <input type="text" name="customer_tc_no" id="customer_tc_no" class="form-control" value="{{ $order->customer_tc_no }}" maxlength="11">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6" style="display: none;">
                                <label for="customer_email" class="form-label">Email</label>
                                <input type="email" name="customer_email" id="customer_email" class="form-control" value="{{ $order->customer_email }}">
                            </div>
                            <div class="col-md-6" style="display: none;">
                                <label for="shipping_city" class="form-label">Şehir</label>
                                <input type="text" name="shipping_city" id="shipping_city" class="form-control" value="{{ $order->shipping_city }}">
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6" style="display: none;">
                                <label for="shipping_district" class="form-label">İlçe</label>
                                <input type="text" name="shipping_district" id="shipping_district" class="form-control" value="{{ $order->shipping_district }}">
                            </div>
                            <div class="col-md-6">
                                <label for="shipping_address" class="form-label">Adres</label>
                                <textarea name="shipping_address" id="shipping_address" class="form-control" rows="2">{{ $order->shipping_address }}</textarea>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-12">
                                <label for="note" class="form-label">Not</label>
                                <textarea name="note" id="note" class="form-control" rows="2">{{ $order->note }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Sepet -->
                <div class="card mb-4">
                    <div class="card-header">Sepet</div>
                    <div class="card-body">
                        <div id="cart_items">
                            {{-- Items will be loaded via JS --}}
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Toplam:</strong>
                            <strong id="cart_total">0.00 {{ $order->currency }}</strong>
                        </div>
                        <div class="mt-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-12">
                                    <label class="form-label mb-1">Ödeme Kırılımı</label>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-coins"></i></span>
                                        <input type="number" step="0.01" min="0" name="crash" id="crash" class="form-control" placeholder="Nakit" value="{{ number_format((float)($order->crash ?? 0), 2, '.', '') }}">
                                        <button type="button" class="btn btn-outline-secondary" title="Toplama eşitle" onclick="setPaymentToTotal('crash')">
                                            <i class="fas fa-equals"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-credit-card"></i></span>
                                        <input type="number" step="0.01" min="0" name="credit_card" id="credit_card" class="form-control" placeholder="Kredi Kartı" value="{{ number_format((float)($order->credit_card ?? 0), 2, '.', '') }}">
                                        <button type="button" class="btn btn-outline-secondary" title="Toplama eşitle" onclick="setPaymentToTotal('credit_card')">
                                            <i class="fas fa-equals"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text"><i class="fas fa-university"></i></span>
                                        <input type="number" step="0.01" min="0" name="bank_transfer" id="bank_transfer" class="form-control" placeholder="Havale/EFT" value="{{ number_format((float)($order->bank_transfer ?? 0), 2, '.', '') }}">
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
                        <button type="submit" class="btn btn-success w-100" id="saveBtn">Güncelle</button>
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

// Mevcut sipariş ürünlerini sepete yükle
@foreach($orderItems as $item)
    cart.push({
        barcode: '{{ $item->barcode }}',
        product_title: '{{ $item->product_title }}',
        quantity: {{ $item->quantity }},
        price: {{ $item->price }},
        total: {{ $item->total }}
    });
@endforeach

// Sayfa yüklendiğinde sepeti güncelle
document.addEventListener('DOMContentLoaded', function() {
    updateCartDisplay();
    // Ödeme yöntemi göster/gizle
    const isPaidSelect = document.getElementById('is_paid');
    const paymentMethodRow = document.getElementById('payment_method_row');

    function togglePaymentMethod() {
        paymentMethodRow.style.display = isPaidSelect.value === '1' ? 'block' : 'none';
    }

    togglePaymentMethod();
    isPaidSelect.addEventListener('change', togglePaymentMethod);
});

function updateCartDisplay() {
    const cartItemsContainer = document.getElementById('cart_items');
    const cartTotalElement = document.getElementById('cart_total');
    const selectedItemsInput = document.getElementById('selected_items');

    if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<p class="text-muted">Bu siparişte ürün bulunmamaktadır.</p>';
        cartTotalElement.innerText = '0.00 {{ $order->currency }}';
        cartTotalNumeric = 0;
        selectedItemsInput.value = '[]';
        return;
    }

    let itemsHtml = '<ul class="list-group list-group-flush">';
    let total = 0;

    cart.forEach((item, index) => {
        itemsHtml += `
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <strong>${item.product_title}</strong><br>
                    <small>Adet: ${item.quantity} | Fiyat: ${parseFloat(item.price).toFixed(2)}</small>
                </div>
                <strong>${parseFloat(item.total).toFixed(2)} {{ $order->currency }}</strong>
            </li>
        `;
        total += parseFloat(item.total);
    });

    itemsHtml += '</ul>';
    cartItemsContainer.innerHTML = itemsHtml;
    cartTotalNumeric = parseFloat((total || 0).toFixed(2));
    cartTotalElement.innerText = `${cartTotalNumeric.toFixed(2)} {{ $order->currency }}`;
    selectedItemsInput.value = JSON.stringify(cart);
}

// Ödeme alanını toplam tutara eşitle
function setPaymentToTotal(fieldId) {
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
