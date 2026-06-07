@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>İndirim Detayı</h2>
        <div class="d-flex gap-2">
                            <a href="{{ route('discounts.edit', $discount['id'] ?? '') }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Düzenle
            </a>
            <a href="{{ route('discounts.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Geri Dön
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                                            <h5 class="card-title mb-0">{{ $discount['title'] ?? 'Başlık Yok' }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>İndirim Bilgileri</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Başlık:</strong></td>
                                    <td>{{ $discount['title'] ?? 'Başlık Yok' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kapsam:</strong></td>
                                    <td>
                                                                    @if(($discount['scope'] ?? '') === 'all')
                                <span class="badge bg-primary">Tüm Ürünler</span>
                            @elseif(($discount['scope'] ?? '') === 'selectedProducts')
                                <span class="badge bg-success">Seçili Ürünler</span>
                            @elseif(($discount['scope'] ?? '') === 'selectedCategories')
                                <span class="badge bg-info">Seçili Kategoriler</span>
                            @else
                                <span class="badge bg-secondary">{{ $discount['scope'] ?? 'Bilinmiyor' }}</span>
                            @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>İndirim Türü:</strong></td>
                                    <td>
                                        @if(($discount['type'] ?? '') === 'amount')
                                            <span class="badge bg-warning text-dark">Tutar İndirimi</span>
                                        @elseif(($discount['type'] ?? '') === 'percent')
                                            <span class="badge bg-info">Yüzde İndirimi</span>
                                        @else
                                            <span class="badge bg-secondary">{{ $discount['type'] ?? 'Bilinmiyor' }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>İndirim Değeri:</strong></td>
                                    <td>
                                        @if(($discount['type'] ?? '') === 'amount')
                                            {{ number_format($discount['amountOff'] ?? 0, 2) }} {{ $discount['currency'] ?? 'TRY' }}
                                        @elseif(($discount['type'] ?? '') === 'percent')
                                            %{{ $discount['percentOff'] ?? 0 }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Gereksinim Bilgileri</h6>
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Gereksinim Türü:</strong></td>
                                    <td>
                                        @if(($discount['requirement'] ?? '') === 'amount')
                                            <span class="badge bg-success">Minimum Tutar</span>
                                        @elseif(($discount['requirement'] ?? '') === 'quantity')
                                            <span class="badge bg-info">Minimum Adet</span>
                                        @else
                                            <span class="badge bg-secondary">{{ $discount['requirement'] ?? 'Bilinmiyor' }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Gereksinim Değeri:</strong></td>
                                    <td>
                                        @if(($discount['requirement'] ?? '') === 'amount')
                                            {{ number_format($discount['amountMinimum'] ?? 0, 2) }} {{ $discount['currency'] ?? 'TRY' }}
                                        @elseif(($discount['requirement'] ?? '') === 'quantity')
                                            {{ $discount['quantityMinimum'] ?? 0 }} Adet
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Para Birimi:</strong></td>
                                    <td><span class="badge bg-secondary">{{ $discount['currency'] ?? 'TRY' }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Başlangıç Tarihi:</strong></td>
                                    <td>{{ isset($discount['startsAt']) ? \Carbon\Carbon::parse($discount['startsAt'])->format('d.m.Y H:i') : '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Bitiş Tarihi:</strong></td>
                                    <td>{{ isset($discount['expiresAt']) ? \Carbon\Carbon::parse($discount['expiresAt'])->format('d.m.Y H:i') : '-' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if(($discount['scope'] ?? '') === 'selectedProducts' && !empty($discount['productIds'] ?? []))
                        <div class="mt-4">
                            <h6>Seçili Ürünler</h6>
                            <div class="row">
                                @foreach($discount['productIds'] as $productId)
                                    <div class="col-md-3 mb-2">
                                        <span class="badge bg-light text-dark">{{ $productId }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(($discount['scope'] ?? '') === 'selectedCategories' && !empty($discount['categoryIds'] ?? []))
                        <div class="mt-4">
                            <h6>Seçili Kategoriler</h6>
                            <div class="row">
                                @foreach($discount['categoryIds'] as $categoryId)
                                    @php
                                        $categoryName = $categoryNames[$categoryId] ?? $categoryId;
                                    @endphp
                                    <div class="col-md-3 mb-2">
                                        <span class="badge bg-light text-dark">{{ $categoryName }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Durum Bilgisi</h6>
                </div>
                <div class="card-body">
                    @php
                        $now = \Carbon\Carbon::now();
                        $startDate = isset($discount['startsAt']) ? \Carbon\Carbon::parse($discount['startsAt']) : null;
                        $endDate = isset($discount['expiresAt']) ? \Carbon\Carbon::parse($discount['expiresAt']) : null;
                        
                        if (!$startDate || !$endDate) {
                            $status = 'Bilinmiyor';
                            $badge = 'bg-secondary';
                            $description = 'Tarih bilgisi eksik.';
                        } elseif ($now < $startDate) {
                            $status = 'Bekliyor';
                            $badge = 'bg-warning text-dark';
                            $description = 'İndirim henüz aktif değil.';
                        } elseif ($now > $endDate) {
                            $status = 'Süresi Doldu';
                            $badge = 'bg-danger';
                            $description = 'İndirim süresi dolmuş.';
                        } else {
                            $status = 'Aktif';
                            $badge = 'bg-success';
                            $description = 'İndirim şu anda aktif.';
                        }
                    @endphp
                    
                    <div class="text-center">
                        <span class="badge {{ $badge }} fs-6 mb-2">{{ $status }}</span>
                        <p class="text-muted">{{ $description }}</p>
                    </div>

                    <div class="mt-3">
                        <small class="text-muted">
                            <strong>Oluşturulma:</strong><br>
                            {{ isset($discount['dateCreated']) ? \Carbon\Carbon::parse($discount['dateCreated'])->format('d.m.Y H:i') : '-' }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 