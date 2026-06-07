@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Kargo Detayı</h1>
        <div>
            <a href="{{ route('shippings.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Geri Dön
            </a>
            <a href="{{ route('shippings.edit', $shipping->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Düzenle
            </a>
        </div>
    </div>

    <!-- Başarı mesajları -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Bilgi mesajları -->
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle"></i>
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="bi bi-truck"></i> Kargo Bilgileri
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th width="150">Kargo Kodu:</th>
                            <td>{{ $shipping->code ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Sipariş ID:</th>
                            <td>{{ $shipping->order_id }}</td>
                        </tr>
                        <tr>
                            <th>Durum:</th>
                            <td>
                                @if($shipping->status === 'shipped')
                                    <span class="badge bg-success">Kargolandı</span>
                                @else
                                    <span class="badge bg-warning">Kargolanmadı</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Yöntem:</th>
                            <td>
                                @if($shipping->method === 'standard')
                                    <span class="badge bg-primary">Standart</span>
                                @else
                                    <span class="badge bg-info">Anlaşmalı</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Tip:</th>
                            <td>
                                @switch($shipping->type)
                                    @case('firstShipment')
                                        <span class="badge bg-success">İlk Kargo</span>
                                        @break
                                    @case('secondShipment')
                                        <span class="badge bg-warning">İkinci Kargo</span>
                                        @break
                                    @case('returnShipment')
                                        <span class="badge bg-danger">İade Kargo</span>
                                        @break
                                    @default
                                        <span class="badge bg-secondary">{{ $shipping->type }}</span>
                                @endswitch
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th width="150">Kargo Firması:</th>
                            <td>{{ $shipping->company ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Takip Numarası:</th>
                            <td>
                                @if($shipping->tracking_number)
                                    {{ $shipping->tracking_number }}
                                    @if($shipping->tracking_url)
                                        <a href="{{ $shipping->tracking_url }}" target="_blank" class="btn btn-sm btn-outline-primary ms-2">
                                            <i class="bi bi-box-arrow-up-right"></i> Takip Et
                                        </a>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Takip URL:</th>
                            <td>
                                @if($shipping->tracking_url)
                                    <a href="{{ $shipping->tracking_url }}" target="_blank">{{ $shipping->tracking_url }}</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <th>Oluşturulma:</th>
                            <td>{{ $shipping->date_created ?? $shipping->created_at }}</td>
                        </tr>
                        <tr>
                            <th>Kargolama:</th>
                            <td>{{ $shipping->date_dispatched ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Maliyet:</th>
                            <td>{{ $shipping->cost ?? '-' }} {{ $shipping->currency ?? '₺' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            @if($shipping->size || $shipping->weight || $shipping->cost)
            <hr>
            <h6 class="mb-3">Fiziksel Bilgiler</h6>
            <div class="row">
                <div class="col-md-4">
                    @if($shipping->size)
                    <div class="mb-2">
                        <strong>Boyut:</strong> {{ $shipping->size }} {{ $shipping->size_unit ?? '' }}
                    </div>
                    @endif
                </div>
                <div class="col-md-4">
                    @if($shipping->weight)
                    <div class="mb-2">
                        <strong>Ağırlık:</strong> {{ $shipping->weight }} {{ $shipping->weight_unit ?? '' }}
                    </div>
                    @endif
                </div>
                <div class="col-md-4">
                    @if($shipping->cost)
                    <div class="mb-2">
                        <strong>Maliyet:</strong> {{ $shipping->cost }} {{ $shipping->currency ?? '₺' }}
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Sipariş Bilgileri -->
    @if(str_starts_with($shipping->order_id, 'SH-'))
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-cart"></i> Shopier Sipariş Bilgileri
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Bu kargo kaydı Shopier siparişine ait. Sipariş detayları için 
                    <a href="{{ route('orders.show', $shipping->order_id) }}" class="text-decoration-none">
                        sipariş sayfasını ziyaret edin
                    </a>.
                </p>
            </div>
        </div>
    @else
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-cart"></i> İnternet Sipariş Bilgileri
                </h5>
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Bu kargo kaydı internet siparişine ait. Sipariş detayları için 
                    <a href="{{ route('orders.show', $shipping->order_id) }}" class="text-decoration-none">
                        sipariş sayfasını ziyaret edin
                    </a>.
                </p>
            </div>
        </div>
    @endif
</div>
@endsection 