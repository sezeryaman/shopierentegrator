@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Tüm Siparişler</h2>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('orders.sync-shopier') }}" class="d-inline" id="syncForm">
                @csrf
                <button type="submit" class="btn btn-outline-info" id="syncBtn" title="Shopier'dan son 2 günlük siparişleri çek">
                    <i class="bi bi-cloud-download me-1"></i> Shopier Senkronla
                </button>
            </form>
            <a href="{{ route('orders.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Yeni Sipariş Ekle
            </a>
        </div>
    </div>

    {{-- Flash Mesajları --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Filtreleme Alanı -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-funnel"></i> Filtreleme
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('orders.index') }}" id="filterForm">
                <div class="row">
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="order_type" class="form-label">Sipariş Türü</label>
                            <select class="form-select" id="order_type" name="order_type">
                                @foreach($filterOptions['order_types'] as $value => $label)
                                    <option value="{{ $value }}" {{ $filters['order_type'] == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="status" class="form-label">Durum</label>
                            <select class="form-select" id="status" name="status">
                                @foreach($filterOptions['statuses'] as $value => $label)
                                    <option value="{{ $value }}" {{ $filters['status'] == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="payment_status" class="form-label">Ödeme Durumu</label>
                            <select class="form-select" id="payment_status" name="payment_status">
                                @foreach($filterOptions['payment_statuses'] as $value => $label)
                                    <option value="{{ $value }}" {{ $filters['payment_status'] == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="payment_method" class="form-label">Ödeme Yöntemi</label>
                            <select class="form-select" id="payment_method" name="payment_method">
                                @foreach($filterOptions['payment_methods'] as $value => $label)
                                    <option value="{{ $value }}" {{ $filters['payment_method'] == $value ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <div class="mb-3">
                            <label for="personnel_id" class="form-label">Personel</label>
                            <select class="form-select" id="personnel_id" name="personnel_id">
                                <option value="">Tüm Personel</option>
                                @foreach($personnelOptions as $p)
                                    <option value="{{ $p['id'] }}" {{ $filters['personnel_id'] == $p['id'] ? 'selected' : '' }}>
                                        {{ $p['name'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="order_id" class="form-label">Sipariş Numarası</label>
                            <input type="text" class="form-control" id="order_id" name="order_id" 
                                   value="{{ $filters['order_id'] }}" placeholder="Sipariş no ara...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Müşteri Adı</label>
                            <input type="text" class="form-control" id="customer_name" name="customer_name" 
                                   value="{{ $filters['customer_name'] }}" placeholder="Müşteri adı ara...">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="date_from" class="form-label">Başlangıç Tarihi</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="{{ $filters['date_from'] }}">
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="mb-3">
                            <label for="date_to" class="form-label">Bitiş Tarihi</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="{{ $filters['date_to'] }}">
                        </div>
                    </div>
                    
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="mb-3 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i> Filtrele
                            </button>
                            <a href="{{ route('orders.index') }}" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Filtreleri Temizle
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Sonuç Bilgisi -->
    @if(array_filter($filters))
        <div class="alert alert-info mb-3">
            <i class="bi bi-info-circle"></i> 
            <strong>{{ $pagination->total() }}</strong> sipariş bulundu
            <span class="badge bg-success ms-2">Toplam Tutar{{ isset($paymentMethodForTotal) && $paymentMethodForTotal ? ' (' . $paymentMethodForTotal . '):' : ':' }} {{ number_format($totalAmount, 2) }} TL</span>
            @if($filters['order_type'])
                <span class="badge bg-primary ms-2">{{ $filterOptions['order_types'][$filters['order_type']] }}</span>
            @endif
            @if($filters['status'])
                <span class="badge bg-warning ms-2">{{ $filterOptions['statuses'][$filters['status']] }}</span>
            @endif
            @if($filters['payment_status'])
                <span class="badge bg-{{ $filters['payment_status'] == 'paid' ? 'success' : 'danger' }} ms-2">
                    {{ $filterOptions['payment_statuses'][$filters['payment_status']] }}
                </span>
            @endif
            @if($filters['personnel_id'])
                @php
                    $personnelName = collect($personnelOptions)->firstWhere('id', $filters['personnel_id'])['name'] ?? 'Bilinmeyen Personel';
                @endphp
                <span class="badge bg-info ms-2">{{ $personnelName }}</span>
            @endif
            @if($filters['customer_name'])
                <span class="badge bg-secondary ms-2">Müşteri: {{ $filters['customer_name'] }}</span>
            @endif
        </div>
    @else
        <!-- Filtre yoksa da toplam tutarı göster -->
        <div class="alert alert-info mb-3">
            <i class="bi bi-info-circle"></i> 
            <strong>{{ $pagination->total() }}</strong> sipariş bulundu
            <span class="badge bg-success ms-2">Toplam Tutar{{ isset($paymentMethodForTotal) && $paymentMethodForTotal ? ' (' . $paymentMethodForTotal . '):' : ':' }} {{ number_format($totalAmount, 2) }} TL</span>
        </div>
    @endif

    <!-- Pagination Bilgileri -->
    @if($pagination->total() > 0)
        <div class="row mb-3">
            <div class="col-md-6">
                <small class="text-muted">
                    Toplam {{ $pagination->total() }} sipariş
                    @if($pagination->lastPage() > 1)
                        <br>Sayfa {{ $pagination->currentPage() }} / {{ $pagination->lastPage() }}
                    @endif
                </small>
            </div>
            <div class="col-md-6 text-end">
                <small class="text-muted">
                    {{ $pagination->firstItem() }}-{{ $pagination->lastItem() }} arası gösteriliyor
                </small>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Tarih</th>
                    <th>Tür</th>
                    <th>Müşteri</th>
                    <th>Telefon</th>
                  
                    <th>Durum</th>
                    <th>Ödeme</th>
                    <th>Ödeme Yöntemi</th>
                    <th>Kargo Durumu</th>
                    <th>Toplam</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($paginatedOrders as $order)
                    <tr>
                        <td>{{ $order['id'] }}</td>
                        <td>{{ $order['date_created'] ? $order['date_created']->format('d.m.Y H:i') : '-' }}</td>
                        <td>
                            @if($order['order_type'] === 'shopier')
                                <span class="badge bg-primary">Shopier</span>
                            @elseif($order['order_type'] === 'store')
                                <span class="badge bg-success">Mağaza</span>
                            @else
                                <span class="badge bg-info">İnternet</span>
                            @endif
                        </td>
                        <td>{{ trim($order['customer_name']) ?: 'Belirtilmemiş' }}</td>
                        <td>{{ trim($order['customer_phone'] ?? '') ?: 'Belirtilmemiş' }}</td>
                        
                        <td>
                            @if($order['status'] === 'fulfilled')
                                <span class="badge bg-success">Tamamlandı</span>
                            @else
                                <span class="badge bg-warning text-dark">Bekliyor</span>
                            @endif
                        </td>
                        <td>
                            @if($order['payment_status'] === 'paid')
                                <span class="badge bg-success">Ödendi</span>
                            @elseif($order['payment_status'] === 'unpaid')
                                <span class="badge bg-danger">Ödenmedi</span>
                            @else
                                <span class="badge bg-secondary">{{ $order['payment_status'] ?? 'Belirsiz' }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary">{{ $order['payment_method'] ?? 'Belirtilmemiş' }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $order['shipping_badge'] }}">{{ $order['shipping_status'] }}</span>
                        </td>
                        <td>
                            {{ number_format($order['total'], 2) }} {{ $order['currency'] }}
                            @php
                                $cash = (float) ($order['payment_cash'] ?? 0);
                                $cc = (float) ($order['payment_credit_card'] ?? 0);
                                $bt = (float) ($order['payment_bank_transfer'] ?? 0);
                                $hasBreakdown = $cash > 0 || $cc > 0 || $bt > 0;
                                $cur = $order['currency'] ?? 'TRY';
                                $breakdownLines = [];
                                if ($cash > 0) $breakdownLines[] = 'Nakit: ' . number_format($cash, 2) . ' ' . $cur;
                                if ($cc > 0) $breakdownLines[] = 'Kredi Kartı: ' . number_format($cc, 2) . ' ' . $cur;
                                if ($bt > 0) $breakdownLines[] = 'Havale/EFT: ' . number_format($bt, 2) . ' ' . $cur;
                                $tooltipHtml = implode('<br>', $breakdownLines);
                            @endphp
                            @if($hasBreakdown)
                                <i class="bi bi-pie-chart-fill text-secondary ms-1" data-bs-toggle="tooltip" data-bs-html="true" data-bs-title="{!! $tooltipHtml !!}" style="cursor: help;" aria-label="Ödeme kırılımı"></i>
                            @endif
                        </td>
                        <td>
                            @if($order['is_local'])
                                <a href="{{ route('orders.show', str_replace('DB-', '', $order['id'])) }}" class="btn btn-sm btn-outline-primary">Görüntüle</a>
                            @else
                                <a href="{{ route('orders.show', $order['id']) }}" class="btn btn-sm btn-outline-primary">Görüntüle</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">Kayıtlı sipariş yok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    @if($pagination->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $pagination->links() }}
        </div>
    @endif
</div>

<!-- Makbuz Popup Modal -->
@if(session('show_receipt_popup'))
<div class="modal fade" id="receiptPopupModal" tabindex="-1" aria-labelledby="receiptPopupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="receiptPopupModalLabel">
                    <i class="bi bi-receipt me-2"></i>Fiş Yazdırma İşlemi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <i class="bi bi-receipt display-4 text-warning mb-3"></i>
                    <h5>Sipariş başarıyla oluşturuldu!</h5>
                    <p class="text-muted">fiş yazıcısı için fiş yazdırmak istiyor musunuz?</p>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-primary" onclick="printReceipt()">
                    <i class="bi bi-printer me-2"></i>Fiş Yazdır
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeReceiptPopup()">
                    <i class="bi bi-x-circle me-2"></i>Yazdırma
                </button>
            </div>
        </div>
    </div>
</div>
@endif

<script>
// Shopier senkron butonu loading
document.getElementById('syncForm').addEventListener('submit', function() {
    var btn = document.getElementById('syncBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Senkronlanıyor...';
});

// Makbuz popup'ını kontrol et ve göster
document.addEventListener('DOMContentLoaded', function() {
    @if(session('show_receipt_popup'))
        // Popup'ı göster
        const modal = new bootstrap.Modal(document.getElementById('receiptPopupModal'));
        modal.show();
    @endif

    // Ödeme kırılımı tooltip'lerini başlat
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function(el) {
        new bootstrap.Tooltip(el);
    });

    // Filtreleme formunu otomatik gönder
    const filterForm = document.getElementById('filterForm');
    const filterInputs = filterForm.querySelectorAll('select, input[type="date"]');
    
    filterInputs.forEach(input => {
        input.addEventListener('change', function() {
            filterForm.submit();
        });
    });
    
    // Müşteri adı filtresi - 5 harf sonra otomatik filtreleme
    const customerNameInput = document.getElementById('customer_name');
    let customerNameTimeout;
    
    customerNameInput.addEventListener('input', function() {
        clearTimeout(customerNameTimeout);
        
        // 5 harf sonra otomatik filtreleme
        if (this.value.length >= 5) {
            customerNameTimeout = setTimeout(() => {
                filterForm.submit();
            }, 1000); // 1 saniye bekle
        }
    });
    
    // Enter tuşuna basıldığında da filtrele
    customerNameInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            clearTimeout(customerNameTimeout);
            filterForm.submit();
        }
    });
});

// Makbuz yazdırma fonksiyonu
function printReceipt() {
    const receiptUrl = '{{ session('receipt_url') }}';
    
    // Yeni sekmede makbuzu aç
    const newWindow = window.open(receiptUrl, '_blank');
    
    if (newWindow) {
        console.log('Makbuz yeni sekmede açıldı');
    } else {
        console.log('Yeni sekme açılamadı');
        alert('Makbuz yeni sekmede açılamadı. Popup blocker\'ı kontrol edin.');
    }
    
    // Popup'ı kapat
    closeReceiptPopup();
}

// Makbuz popup'ını kapatma fonksiyonu
function closeReceiptPopup() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('receiptPopupModal'));
    if (modal) {
        modal.hide();
    }
    
    // Session'dan popup verilerini temizle
    fetch('/clear-receipt-url', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
        }
    }).catch(error => console.error('Receipt URL temizleme hatası:', error));
}
</script>
@endsection 