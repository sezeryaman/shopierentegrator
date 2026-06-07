@extends('layouts.app')

@section('title', 'İade Düzenle - Shopier')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>İade Düzenle #{{ $refund->id }}
                    </h5>
                </div>
                <div class="card-body">
                    <!-- İade Bilgileri Özeti -->
                    <div class="alert alert-info mb-4">
                        <h6><i class="fas fa-info-circle me-2"></i>İade Bilgileri</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Sipariş ID:</strong> {{ $refund->order_id }}<br>
                                <strong>Sipariş Türü:</strong> {{ $refund->order_type_text }}<br>
                                <strong>İade Türü:</strong> {{ $refund->type_text }}
                            </div>
                            <div class="col-md-6">
                                <strong>İade Tutarı:</strong> {{ number_format($refund->total, 2) }} {{ $refund->currency }}<br>
                                <strong>Mevcut Durum:</strong> 
                                <span class="badge bg-{{ $refund->status === 'pending' ? 'warning' : ($refund->status === 'succeeded' ? 'success' : 'danger') }}">
                                    {{ $refund->status_text }}
                                </span>
                            </div>
                        </div>
                        
                        <!-- Müşteri Bilgileri -->
                        @if($order)
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6><i class="fas fa-user me-2"></i>Müşteri Bilgileri</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>Ad Soyad:</strong><br>
                                            @if($refund->order_type === 'shopier')
                                                {{ ($order['shippingInfo']['firstName'] ?? '') . ' ' . ($order['shippingInfo']['lastName'] ?? '') }}
                                            @else
                                                {{ $order->customer_first_name ?? '' }} {{ $order->customer_last_name ?? '' }}
                                            @endif
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Telefon:</strong><br>
                                            @if($refund->order_type === 'shopier')
                                                {{ $order['shippingInfo']['phone'] ?? 'N/A' }}
                                            @else
                                                {{ $order->customer_phone ?? 'N/A' }}
                                            @endif
                                        </div>
                                        <div class="col-md-4">
                                            <strong>E-posta:</strong><br>
                                            @if($refund->order_type === 'shopier')
                                                {{ $order['shippingInfo']['email'] ?? 'N/A' }}
                                            @else
                                                {{ $order->customer_email ?? 'N/A' }}
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <form action="{{ route('refunds.update', $refund) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">İade Durumu <span class="text-danger">*</span></label>
                                    <select class="form-select @error('status') is-invalid @enderror" 
                                            id="status" 
                                            name="status" 
                                            required>
                                        <option value="pending" {{ old('status', $refund->status) === 'pending' ? 'selected' : '' }}>Beklemede</option>
                                        <option value="succeeded" {{ old('status', $refund->status) === 'succeeded' ? 'selected' : '' }}>Başarılı</option>
                                        <option value="failed" {{ old('status', $refund->status) === 'failed' ? 'selected' : '' }}>Başarısız</option>
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">
                                        <strong>Önemli:</strong> Durum "Başarılı" olarak değiştirildiğinde, iade edilen ürünlerin stokları otomatik olarak geri eklenir.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="reason" class="form-label">İade Nedeni</label>
                            <textarea class="form-control @error('reason') is-invalid @enderror" 
                                      id="reason" 
                                      name="reason" 
                                      rows="4" 
                                      placeholder="İade nedenini güncelleyin...">{{ old('reason', $refund->reason) }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Stok Uyarısı -->
                        @if($refund->status === 'pending')
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>Dikkat:</strong> Bu iade henüz beklemede durumunda. 
                                Durumu "Başarılı" olarak değiştirdiğinizde, aşağıdaki ürünlerin stokları otomatik olarak geri eklenir:
                                
                                @if($refund->items && is_array($refund->items))
                                    <div class="mt-2">
                                        <strong>İade Edilecek Ürünler:</strong>
                                        <ul class="mb-0 mt-1">
                                            @foreach($refund->items as $item)
                                                <li>
                                                    Ürün ID: {{ $item['product_id'] ?? 'N/A' }}
                                                    @if(isset($item['variant_id']))
                                                        - Varyant ID: {{ $item['variant_id'] }}
                                                    @endif
                                                    - Miktar: {{ $item['quantity'] ?? 0 }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($refund->status === 'succeeded')
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                <strong>Bilgi:</strong> Bu iade başarıyla tamamlanmış. 
                                Aşağıdaki ürünlerin stokları zaten geri eklenmiş durumda:
                                
                                @if($refund->items && is_array($refund->items))
                                    <div class="mt-2">
                                        <strong>Stok Güncellenen Ürünler:</strong>
                                        <ul class="mb-0 mt-1">
                                            @foreach($refund->items as $item)
                                                <li>
                                                    Ürün ID: {{ $item['product_id'] ?? 'N/A' }}
                                                    @if(isset($item['variant_id']))
                                                        - Varyant ID: {{ $item['variant_id'] }}
                                                    @endif
                                                    - Eklenen Miktar: {{ $item['quantity'] ?? 0 }}
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('refunds.show', $refund) }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i> Geri Dön
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Güncelle
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 