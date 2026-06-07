@extends('layouts.app')

@section('title', 'Yeni İade Talebi - Shopier')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Session Mesajları -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Hata:</strong> Lütfen aşağıdaki hataları düzeltin:
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-undo me-2"></i>Yeni İade Talebi
                    </h5>
                </div>
                <div class="card-body">
                    @if($order)
                        <div class="alert alert-info mb-4">
                            <h6><i class="fas fa-info-circle me-2"></i>Sipariş Bilgileri</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Sipariş ID:</strong> {{ $order['id'] ?? $order->shopier_id ?? 'N/A' }}<br>
                                    <strong>Müşteri:</strong> {{ $order['customerName'] ?? $order->customer_name ?? 'N/A' }}<br>
                                    <strong>Toplam Tutar:</strong> {{ number_format($order['total'] ?? $order->total ?? 0, 2) }} {{ $order['currency'] ?? $order->currency ?? 'TRY' }}
                                </div>
                                <div class="col-md-6">
                                    <strong>Sipariş Türü:</strong> 
                                    @if($orderType === 'shopier')
                                        Shopier
                                    @elseif($orderType === 'local')
                                        @if(isset($order['source']) && $order['source'] === 'store')
                                            Mağaza
                                        @elseif(isset($order['source']) && $order['source'] === 'internet')
                                            İnternet
                                        @else
                                            Yerel Sipariş
                                        @endif
                                    @else
                                        {{ $orderType }}
                                    @endif
                                    <br>
                                    <strong>Sipariş Tarihi:</strong> {{ isset($order['dateCreated']) ? \Carbon\Carbon::parse($order['dateCreated'])->format('d.m.Y H:i') : ($order->created_at ? $order->created_at->format('d.m.Y H:i') : 'N/A') }}
                                </div>
                            </div>
                            
                            <!-- Müşteri Bilgileri -->
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6><i class="fas fa-user me-2"></i>Müşteri Bilgileri</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>Ad Soyad:</strong><br>
                                            @if($orderType === 'shopier')
                                                {{ ($order['shippingInfo']['firstName'] ?? '') . ' ' . ($order['shippingInfo']['lastName'] ?? '') }}
                                            @else
                                                {{ $order->customer_first_name ?? '' }} {{ $order->customer_last_name ?? '' }}
                                            @endif
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Telefon:</strong><br>
                                            @if($orderType === 'shopier')
                                                {{ $order['shippingInfo']['phone'] ?? 'N/A' }}
                                            @else
                                                {{ $order->customer_phone ?? 'N/A' }}
                                            @endif
                                        </div>
                                        <div class="col-md-4">
                                            <strong>E-posta:</strong><br>
                                            @if($orderType === 'shopier')
                                                {{ $order['shippingInfo']['email'] ?? 'N/A' }}
                                            @else
                                                {{ $order->customer_email ?? 'N/A' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <form id="refundForm" action="{{ route('refunds.store') }}" method="POST">
                            @csrf
                            
                            <input type="hidden" name="order_id" value="{{ $orderId }}">
                            <input type="hidden" name="order_type" value="{{ $orderType }}">
                            {{-- Seçilen ürünleri ve adetlerini tutacak gizli alan --}}
                            <input type="hidden" name="refund_items" id="refundItemsInput">
                            {{-- Hesaplanan toplam iade tutarını tutacak gizli alan --}}
                            <input type="hidden" name="total" id="totalRefundInput">

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="type" class="form-label">İade Türü <span class="text-danger">*</span></label>
                                        <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                            <option value="">Seçiniz</option>
                                            <option value="full" {{ old('type') === 'full' ? 'selected' : '' }}>Tam İade</option>
                                            <option value="partial" {{ old('type') === 'partial' ? 'selected' : '' }}>Kısmi İade</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="reason" class="form-label">İade Nedeni <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" rows="4" placeholder="İade nedenini açıklayın..." required>{{ old('reason') }}</textarea>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('refunds.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Geri Dön
                                </a>
                                <button type="submit" class="btn btn-success" id="createRefundBtn">
                                    <i class="fas fa-check me-1"></i> İade Talebi Oluştur
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-danger mb-4">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Hata:</strong> Sipariş bilgileri bulunamadı. 
                            <br><br>
                            <a href="{{ route('orders.index') }}" class="btn btn-primary">
                                <i class="fas fa-list me-1"></i> Sipariş Listesine Git
                            </a>
                        </div>
                        <script>
                            // 3 saniye sonra sipariş listesine yönlendir
                            setTimeout(function() {
                                window.location.href = '{{ route("orders.index") }}';
                            }, 3000);
                        </script>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Kısmi İade Ürün Seçim Modalı -->
@if($order)
<div class="modal fade" id="partialRefundModal" tabindex="-1" aria-labelledby="partialRefundModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="partialRefundModalLabel">Kısmi İade - Ürün Seçimi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">İadesi yapılacak ürünleri ve adetlerini seçin:</p>
                
                @php
                    $lineItems = $order['lineItems'] ?? ($order->lineItems ?? []);
                @endphp

                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th width="50">
                                    <input type="checkbox" id="selectAll" class="form-check-input">
                                </th>
                                <th>Ürün</th>
                                <th>Sipariş Adedi</th>
                                <th>İade Adedi</th>
                                <th>Birim Fiyat</th>
                                <th>İade Tutarı</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($lineItems as $index => $item)
                                @php
                                    // Shopier veya Yerel sipariş için ürün adını al
                                    $productName = $item['productName'] ?? ($item->product_title ?? 'N/A');
                                    $quantity = $item['quantity'] ?? $item->quantity;
                                    $price = $item['price'] ?? $item->price;
                                    
                                    // product_id ve variant_id'yi hem Shopier (dizi) hem de Yerel (nesne) siparişlere uygun al
                                    if (isset($item['productId'])) {
                                        // Shopier siparişi
                                        $productId = $item['productId'];
                                        $variantId = $item['variantId'] ?? null;
                                    } else {
                                        // Yerel sipariş - barcode'dan al
                                        if ($item->barcode && is_object($item->barcode)) {
                                            // barcode bir ilişki objesi
                                            $productId = $item->barcode->product_id;
                                            $variantId = $item->barcode->variation_id;
                                        } else {
                                            // barcode bir string, Barcode tablosundan bul
                                            $barcodeRecord = \App\Models\Barcode::where('barcode', $item->barcode)->first();
                                            $productId = $barcodeRecord ? $barcodeRecord->product_id : 'N/A';
                                            $variantId = $barcodeRecord ? $barcodeRecord->variation_id : null;
                                        }
                                    }
                                @endphp
                                <tr>
                                    <td>
                                        <input type="checkbox" 
                                               class="form-check-input refund-item-checkbox"
                                               data-index="{{ $index }}"
                                               data-quantity="{{ $quantity }}"
                                               data-price="{{ $price }}"
                                               data-product-id="{{ $productId }}"
                                               data-variant-id="{{ $variantId }}">
                                    </td>
                                    <td>{{ $productName }}</td>
                                    <td><span class="badge bg-info">{{ $quantity }}</span></td>
                                    <td>
                                        <input type="number" 
                                               class="form-control form-control-sm refund-quantity-input"
                                               style="width: 80px;"
                                               value="0"
                                               min="0" 
                                               max="{{ $quantity }}"
                                               data-price="{{ $price }}"
                                               data-product-id="{{ $productId }}"
                                               data-variant-id="{{ $variantId }}"
                                               data-max="{{ $quantity }}"
                                               data-index="{{ $index }}"
                                               disabled
                                               >
                                    </td>
                                    <td>{{ number_format($price, 2) }} {{ $order['currency'] ?? $order->currency ?? 'TRY' }}</td>
                                    <td>
                                        <span class="refund-total" data-index="{{ $index }}">
                                            0.00 {{ $order['currency'] ?? $order->currency ?? 'TRY' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <strong>Toplam İade Tutarı: <span id="totalRefundAmount">0.00</span> {{ $order['currency'] ?? $order->currency ?? 'TRY' }}</strong>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="confirmPartialRefundBtn">İadeyi Onayla</button>
            </div>
        </div>
    </div>
</div>
@endif

<style>
    .refund-quantity-input:disabled {
        background-color: #f8f9fa;
        cursor: not-allowed;
    }
    
    .refund-item-checkbox:checked + td .refund-quantity-input {
        background-color: #fff;
        cursor: text;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const refundForm = document.getElementById('refundForm');
    const createRefundBtn = document.getElementById('createRefundBtn');
    const typeSelect = document.getElementById('type');
    const partialRefundModalEl = document.getElementById('partialRefundModal');
    
    if (!partialRefundModalEl) return; // Modal yoksa devam etme

    const partialRefundModal = new bootstrap.Modal(partialRefundModalEl);
    const confirmPartialRefundBtn = document.getElementById('confirmPartialRefundBtn');
    const selectAllCheckbox = document.getElementById('selectAll');
    const refundItemCheckboxes = document.querySelectorAll('.refund-item-checkbox');
    const refundQuantityInputs = document.querySelectorAll('.refund-quantity-input');
    const totalRefundAmount = document.getElementById('totalRefundAmount');
    const refundItemsInput = document.getElementById('refundItemsInput');
    const totalRefundInput = document.getElementById('totalRefundInput');

    // İade tipi değiştiğinde modal aç - KALDIRILDI
    // if (typeSelect) {
    //     typeSelect.addEventListener('change', function() {
    //         if (this.value === 'partial') {
    //             partialRefundModal.show();
    //         }
    //     });
    // }

    // Tümünü seç checkbox'ı
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            refundItemCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
                const index = checkbox.dataset.index;
                const quantityInput = document.querySelector(`.refund-quantity-input[data-index="${index}"]`);
                if (quantityInput) {
                    if (this.checked) {
                        quantityInput.value = quantityInput.dataset.max;
                        quantityInput.disabled = false;
                    } else {
                        quantityInput.value = 0;
                        quantityInput.disabled = true;
                    }
                    updateItemTotal(quantityInput);
                }
            });
            updateTotalAmount();
        });
    }

    // Tekil ürün checkbox'ları
    refundItemCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const index = this.dataset.index;
            const quantityInput = document.querySelector(`.refund-quantity-input[data-index="${index}"]`);
            if (quantityInput) {
                if (this.checked) {
                    quantityInput.value = quantityInput.dataset.max;
                    quantityInput.disabled = false;
                } else {
                    quantityInput.value = 0;
                    quantityInput.disabled = true;
                }
                updateItemTotal(quantityInput);
            }
            updateTotalAmount();
            updateSelectAllCheckbox();
        });
    });

    // Miktar input'ları
    refundQuantityInputs.forEach(input => {
        input.addEventListener('input', function() {
            updateItemTotal(this);
            updateTotalAmount();
            updateSelectAllCheckbox();
        });
    });

    // Ürün toplamını güncelle
    function updateItemTotal(input) {
        const index = input.dataset.index;
        const quantity = parseFloat(input.value) || 0;
        const price = parseFloat(input.dataset.price) || 0;
        const total = quantity * price;
        const totalElement = document.querySelector(`.refund-total[data-index="${index}"]`);
        if (totalElement) {
            totalElement.textContent = total.toFixed(2) + ' ' + (input.dataset.currency || 'TRY');
        }
    }

    // Toplam tutarı güncelle
    function updateTotalAmount() {
        let total = 0;
        refundQuantityInputs.forEach(input => {
            const quantity = parseFloat(input.value) || 0;
            const price = parseFloat(input.dataset.price) || 0;
            total += quantity * price;
        });
        if (totalRefundAmount) {
            totalRefundAmount.textContent = total.toFixed(2) + ' TRY';
        }
    }

    // Tümünü seç checkbox'ını güncelle
    function updateSelectAllCheckbox() {
        if (selectAllCheckbox) {
            const checkedCount = Array.from(refundItemCheckboxes).filter(cb => cb.checked).length;
            const totalCount = refundItemCheckboxes.length;
            selectAllCheckbox.checked = checkedCount === totalCount && totalCount > 0;
            selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < totalCount;
        }
    }

    // Ana form submit butonu
    createRefundBtn.addEventListener('click', function(e) {
        e.preventDefault();

        if (typeSelect.value === 'partial') {
            // Kısmi iade ise modalı göster
            partialRefundModal.show();
        } else if (typeSelect.value === 'full') {
            // Tam iade için tüm ürünleri iade edilecek olarak işaretle
            const items = [];
            let totalRefund = 0;

            // Sipariş ürünlerini al
            @if($order)
                @php
                    $lineItems = $order['lineItems'] ?? ($order->lineItems ?? []);
                @endphp
                @foreach($lineItems as $index => $item)
                    @php
                        if (isset($item['productId'])) {
                            $productId = $item['productId'];
                            $variantId = $item['variantId'] ?? null;
                            $quantity = $item['quantity'];
                            $price = $item['price'];
                        } else {
                            if ($item->barcode && is_object($item->barcode)) {
                                $productId = $item->barcode->product_id;
                                $variantId = $item->barcode->variation_id;
                            } else {
                                $barcodeRecord = \App\Models\Barcode::where('barcode', $item->barcode)->first();
                                $productId = $barcodeRecord ? $barcodeRecord->product_id : 'N/A';
                                $variantId = $barcodeRecord ? $barcodeRecord->variation_id : null;
                            }
                            $quantity = $item->quantity;
                            $price = $item->price;
                        }
                    @endphp
                    items.push({
                        product_id: '{{ $productId }}',
                        variant_id: '{{ $variantId }}',
                        quantity: {{ $quantity }},
                        price: {{ $price }}
                    });
                    totalRefund += {{ $quantity }} * {{ $price }};
                @endforeach
            @endif

            // Gizli alanları doldur
            refundItemsInput.value = JSON.stringify(items);
            totalRefundInput.value = totalRefund.toFixed(2);
            
            // Formu gönder
            refundForm.submit();
        } else {
            alert('Lütfen bir iade türü seçin.');
            return;
        }
    });

    // Modal'daki onay butonu
    if (confirmPartialRefundBtn) {
        confirmPartialRefundBtn.addEventListener('click', function() {
            const items = [];
            let totalRefund = 0;

            refundQuantityInputs.forEach(input => {
                const quantity = parseInt(input.value) || 0;
                if (quantity > 0) {
                    const price = parseFloat(input.dataset.price) || 0;
                    items.push({
                        product_id: input.dataset.productId,
                        variant_id: input.dataset.variantId,
                        quantity: quantity,
                        price: price
                    });
                    totalRefund += quantity * price;
                }
            });

            if (items.length === 0) {
                alert('Lütfen iade edilecek en az bir ürün seçin ve adedini belirtin.');
                return;
            }

            // Toplanan bilgileri gizli input'lara yaz
            refundItemsInput.value = JSON.stringify(items);
            totalRefundInput.value = totalRefund.toFixed(2);
            
            // Modal'ı kapat
            partialRefundModal.hide();
            
            // Formu gönder
            refundForm.submit();
        });
    }
});
</script>
@endsection 