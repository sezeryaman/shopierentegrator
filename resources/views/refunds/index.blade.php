@extends('layouts.app')

@section('title', 'İadeler - Shopier')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="fas fa-undo me-2"></i>İadeler
        </h2>
        <div>
            <a href="{{ route('refunds.sync-shopier') }}" class="btn btn-info">
                <i class="fas fa-sync me-1"></i>Shopier'den Senkronize Et
            </a>
        </div>
    </div>

    <!-- Filtreleme -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtreleme</h5>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('refunds.index') }}" id="filterForm">
                <div class="row">
                    <div class="col-md-2">
                        <label for="status" class="form-label">Durum</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Tümü</option>
                            @foreach($filterOptions['statuses'] as $value => $label)
                                <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="type" class="form-label">İade Türü</label>
                        <select class="form-select" id="type" name="type">
                            <option value="">Tümü</option>
                            @foreach($filterOptions['types'] as $value => $label)
                                <option value="{{ $value }}" {{ request('type') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="order_type" class="form-label">Sipariş Türü</label>
                        <select class="form-select" id="order_type" name="order_type">
                            <option value="">Tümü</option>
                            @foreach($filterOptions['order_types'] as $value => $label)
                                <option value="{{ $value }}" {{ request('order_type') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="order_id" class="form-label">Sipariş ID</label>
                        <input type="text" class="form-control" id="order_id" name="order_id" 
                               value="{{ request('order_id') }}" placeholder="Sipariş ID ara...">
                    </div>
                    <div class="col-md-2">
                        <label for="date_from" class="form-label">Başlangıç Tarihi</label>
                        <input type="date" class="form-control" id="date_from" name="date_from" 
                               value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-2">
                        <label for="date_to" class="form-label">Bitiş Tarihi</label>
                        <input type="date" class="form-control" id="date_to" name="date_to" 
                               value="{{ request('date_to') }}">
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i>Filtrele
                        </button>
                        <a href="{{ route('refunds.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i>Temizle
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Sipariş ID</th>
                            <th>Sipariş Türü</th>
                            <th>İade Türü</th>
                            <th>Tutar</th>
                            <th>Durum</th>
                            <th>Oluşturulma Tarihi</th>
                            <th>İade Tarihi</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($refunds as $refund)
                            <tr>
                                <td>
                                    <strong>{{ $refund->id }}</strong>
                                    @if($refund->shopier_id)
                                        <br><small class="text-muted">Shopier: {{ $refund->shopier_id }}</small>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $refund->order_id }}</strong>
                                </td>
                                <td>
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
                                </td>
                                <td>
                                    <span class="badge bg-{{ $refund->type === 'full' ? 'warning' : 'secondary' }}">
                                        {{ $refund->type_text }}
                                    </span>
                                </td>
                                <td>
                                    <strong>{{ number_format($refund->total, 2) }} {{ $refund->currency }}</strong>
                                </td>
                                <td>
                                    @php
                                        $statusClass = match($refund->status) {
                                            'pending' => 'bg-warning',
                                            'succeeded' => 'bg-success',
                                            'failed' => 'bg-danger',
                                            default => 'bg-secondary'
                                        };
                                    @endphp
                                    <span class="badge {{ $statusClass }}">{{ $refund->status_text }}</span>
                                </td>
                                <td>
                                    @if($refund->created_at)
                                        <strong>{{ $refund->created_at->format('d.m.Y') }}</strong>
                                        <br><small class="text-muted">{{ $refund->created_at->format('H:i') }}</small>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($refund->date_refunded)
                                        <strong>{{ $refund->date_refunded->format('d.m.Y') }}</strong>
                                        <br><small class="text-muted">{{ $refund->date_refunded->format('H:i') }}</small>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('refunds.show', $refund) }}" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> Görüntüle
                                        </a>
                                        @if($refund->status === 'pending')
                                            <a href="{{ route('refunds.edit', $refund) }}" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> Düzenle
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center">İade kaydı bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $refunds->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
</div>

<script>
// Filtreleme formunu otomatik gönder
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    const filterInputs = filterForm.querySelectorAll('select, input[type="text"], input[type="date"]');
    
    filterInputs.forEach(input => {
        input.addEventListener('change', function() {
            filterForm.submit();
        });
    });
});
</script>
@endsection 