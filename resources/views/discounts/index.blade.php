@extends('layouts.app')

@section('content')
<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Otomatik İndirimler</h2>
        <a href="{{ route('discounts.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Yeni İndirim Ekle
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Sonuç Bilgisi -->
    @if($paginator->total() > 0)
        <div class="alert alert-info mb-3">
            <i class="bi bi-info-circle"></i> 
            <strong>{{ $paginator->total() }}</strong> otomatik indirim bulundu
        </div>
    @endif

    <!-- Pagination Bilgileri -->
    @if($paginator->total() > 0)
        <div class="row mb-3">
            <div class="col-md-6">
                <small class="text-muted">
                    Toplam {{ $paginator->total() }} indirim
                    @if($paginator->lastPage() > 1)
                        <br>Sayfa {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                    @endif
                </small>
            </div>
            <div class="col-md-6 text-end">
                <small class="text-muted">
                    {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} arası gösteriliyor
                </small>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Başlık</th>
                    <th>Kapsam</th>
                    <th>Tür</th>
                    <th>Değer</th>
                    <th>Gereksinim</th>
                    <th>Para Birimi</th>
                    <th>Başlangıç</th>
                    <th>Bitiş</th>
                    <th>Durum</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($paginator as $discount)
                    <tr>
                        <td>{{ $discount['id'] ?? 'N/A' }}</td>
                        <td>{{ $discount['title'] ?? 'Başlık Yok' }}</td>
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
                        <td>
                            @if(($discount['type'] ?? '') === 'amount')
                                <span class="badge bg-warning text-dark">Tutar</span>
                            @elseif(($discount['type'] ?? '') === 'percent')
                                <span class="badge bg-info">Yüzde</span>
                            @else
                                <span class="badge bg-secondary">{{ $discount['type'] ?? 'Bilinmiyor' }}</span>
                            @endif
                        </td>
                        <td>
                            @if(($discount['type'] ?? '') === 'amount')
                                {{ number_format($discount['amountOff'] ?? 0, 2) }} {{ $discount['currency'] ?? 'TRY' }}
                            @elseif(($discount['type'] ?? '') === 'percent')
                                %{{ $discount['percentOff'] ?? 0 }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if(($discount['requirement'] ?? '') === 'amount')
                                Min. {{ number_format($discount['amountMinimum'] ?? 0, 2) }} {{ $discount['currency'] ?? 'TRY' }}
                            @elseif(($discount['requirement'] ?? '') === 'quantity')
                                Min. {{ $discount['quantityMinimum'] ?? 0 }} Adet
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-secondary">{{ $discount['currency'] ?? 'TRY' }}</span>
                        </td>
                        <td>{{ isset($discount['startsAt']) ? \Carbon\Carbon::parse($discount['startsAt'])->format('d.m.Y') : '-' }}</td>
                        <td>{{ isset($discount['expiresAt']) ? \Carbon\Carbon::parse($discount['expiresAt'])->format('d.m.Y') : '-' }}</td>
                        <td>
                            @php
                                $now = \Carbon\Carbon::now();
                                $startDate = isset($discount['startsAt']) ? \Carbon\Carbon::parse($discount['startsAt']) : null;
                                $endDate = isset($discount['expiresAt']) ? \Carbon\Carbon::parse($discount['expiresAt']) : null;
                                
                                if (!$startDate || !$endDate) {
                                    $status = 'Bilinmiyor';
                                    $badge = 'bg-secondary';
                                } elseif ($now < $startDate) {
                                    $status = 'Bekliyor';
                                    $badge = 'bg-warning text-dark';
                                } elseif ($now > $endDate) {
                                    $status = 'Süresi Doldu';
                                    $badge = 'bg-danger';
                                } else {
                                    $status = 'Aktif';
                                    $badge = 'bg-success';
                                }
                            @endphp
                            <span class="badge {{ $badge }}">{{ $status }}</span>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                @if(isset($discount['id']))
                                    <a href="{{ route('discounts.show', $discount['id']) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('discounts.edit', $discount['id']) }}" class="btn btn-sm btn-outline-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('discounts.destroy', $discount['id']) }}" method="POST" class="d-inline" onsubmit="return confirm('Bu indirimi silmek istediğinizden emin misiniz?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-muted">ID Yok</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center">Henüz otomatik indirim oluşturulmamış.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    @if($paginator->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $paginator->links() }}
        </div>
    @endif
</div>
@endsection 