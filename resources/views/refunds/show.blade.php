@extends('layouts.app')

@section('title', 'İade Detayı - Shopier')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="fas fa-undo me-2"></i>İade Detayı #{{ $refund->id }}
        </h2>
        <div>
            @if($refund->status === 'pending')
                <a href="{{ route('refunds.edit', $refund) }}" class="btn btn-warning">
                    <i class="fas fa-edit me-1"></i> Düzenle
                </a>
            @endif
            
            @if(!$refund->shopier_id)
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                    <i class="fas fa-trash me-1"></i> İadeyi Sil
                </button>
            @endif
            
            <a href="{{ route('refunds.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Geri Dön
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <!-- İade Bilgileri -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">İade Bilgileri</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>İade ID:</strong> {{ $refund->id }}
                            @if($refund->shopier_id)
                                <br><small class="text-muted">Shopier ID: {{ $refund->shopier_id }}</small>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <strong>Durum:</strong> 
                            @php
                                $statusClass = match($refund->status) {
                                    'pending' => 'bg-warning',
                                    'succeeded' => 'bg-success',
                                    'failed' => 'bg-danger',
                                    default => 'bg-secondary'
                                };
                            @endphp
                            <span class="badge {{ $statusClass }}">{{ $refund->status_text }}</span>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>İade Türü:</strong> 
                            <span class="badge bg-{{ $refund->type === 'full' ? 'warning' : 'secondary' }}">
                                {{ $refund->type_text }}
                            </span>
                        </div>
                        <div class="col-md-6">
                            <strong>Para Birimi:</strong> {{ $refund->currency }}
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>İade Tutarı:</strong> 
                            <span class="h5 text-primary">{{ number_format($refund->total, 2) }} {{ $refund->currency }}</span>
                        </div>
                        <div class="col-md-6">
                            <strong>Sipariş Türü:</strong> 
                            @php
                                $orderTypeClass = match($refund->order_type) {
                                    'shopier' => 'bg-primary',
                                    'local' => 'bg-info',
                                    'store' => 'bg-success',
                                    'internet' => 'bg-warning',
                                    default => 'bg-secondary'
                                };
                            @endphp
                            <span class="badge {{ $orderTypeClass }}">
                                {{ $refund->order_type_text }}
                            </span>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Oluşturulma Tarihi:</strong>
                            @if($refund->created_at)
                                <br>{{ $refund->created_at->format('d.m.Y H:i') }}
                            @else
                                <br><span class="text-muted">-</span>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <strong>İade Tarihi:</strong>
                            @if($refund->date_refunded)
                                <br>{{ $refund->date_refunded->format('d.m.Y H:i') }}
                            @else
                                <br><span class="text-muted">-</span>
                            @endif
                        </div>
                    </div>
                    
                    @if($refund->reason)
                        <div class="row">
                            <div class="col-12">
                                <strong>İade Nedeni:</strong>
                                <div class="mt-2 p-3 bg-light rounded">
                                    {{ $refund->reason }}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Sipariş Bilgileri -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Sipariş Bilgileri</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>Sipariş ID:</strong> {{ $refund->order_id }}
                        </div>
                        <div class="col-md-6">
                            <strong>Sipariş Türü:</strong> {{ $refund->order_type_text }}
                        </div>
                    </div>
                    
                    @if($refund->order_type === 'shopier')
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Bu iade Shopier API üzerinden yönetilmektedir. 
                            Sipariş detaylarını görüntülemek için 
                            <a href="{{ route('orders.show', 'SH-' . $refund->order_id) }}" class="alert-link">sipariş sayfasını</a> ziyaret edin.
                        </div>
                    @else
                        @if($refund->order)
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Müşteri:</strong> {{ $refund->order->customer_first_name }} {{ $refund->order->customer_last_name }}
                                </div>
                                <div class="col-md-6">
                                    <strong>Telefon:</strong> {{ $refund->order->customer_phone }}
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Sipariş Tarihi:</strong> {{ $refund->order->created_at->format('d.m.Y H:i') }}
                                </div>
                                <div class="col-md-6">
                                    <strong>Sipariş Tutarı:</strong> {{ number_format($refund->order->total, 2) }} {{ $refund->order->currency }}
                                </div>
                            </div>
                        @else
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Sipariş bilgileri bulunamadı.
                                <a href="{{ route('orders.show', $refund->order_id) }}" class="alert-link">Sipariş sayfasını ziyaret edin</a>.
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <!-- İşlem Geçmişi -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">İşlem Geçmişi</h6>
                </div>
                <div class="card-body">
                    <div class="timeline">
                        <div class="timeline-item">
                            <div class="timeline-marker bg-primary"></div>
                            <div class="timeline-content">
                                <h6 class="timeline-title">İade Oluşturuldu</h6>
                                <p class="timeline-text">{{ $refund->created_at->format('d.m.Y H:i') }}</p>
                            </div>
                        </div>
                        
                        @if($refund->date_created && $refund->date_created != $refund->created_at)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-info"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">API'de Oluşturuldu</h6>
                                    <p class="timeline-text">{{ $refund->date_created->format('d.m.Y H:i') }}</p>
                                </div>
                            </div>
                        @endif
                        
                        @if($refund->date_refunded)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">İade Tamamlandı</h6>
                                    <p class="timeline-text">{{ $refund->date_refunded->format('d.m.Y H:i') }}</p>
                                    @if($refund->status === 'succeeded')
                                        <small class="text-success">Stoklar güncellendi</small>
                                    @endif
                                </div>
                            </div>
                        @endif
                        
                        @if($refund->updated_at != $refund->created_at)
                            <div class="timeline-item">
                                <div class="timeline-marker bg-secondary"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Son Güncelleme</h6>
                                    <p class="timeline-text">{{ $refund->updated_at->format('d.m.Y H:i') }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -35px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.timeline-content {
    padding-left: 10px;
}

.timeline-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
}

.timeline-text {
    margin: 5px 0 0 0;
    font-size: 12px;
    color: #6c757d;
}
</style>
@endsection 

<script>
function confirmDelete() {
    @if($refund->status === 'succeeded')
        const message = 'Bu iade başarılı durumda. Silme işlemi stoklara müdahale eder. İade edilen ürünlerin stokları geri alınacak. Devam etmek istediğinizden emin misiniz?';
    @else
        const message = 'Bu iadeyi silmek istediğinizden emin misiniz?';
    @endif
    
    if (confirm(message)) {
        // CSRF token'ı al
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // Form oluştur ve gönder
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '{{ route("refunds.destroy", $refund) }}';
        
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = token;
        
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';
        
        form.appendChild(csrfInput);
        form.appendChild(methodInput);
        document.body.appendChild(form);
        form.submit();
    }
}
</script> 