@extends('layouts.app')

@section('title', 'Tedarikçi Hareketleri - Shopier')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-arrow-left-right"></i> Tedarikçi Hareketleri
                    </h5>
                    <a href="{{ route('stock.entry') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Stok Girişi
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Filtreler -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <form method="GET" action="{{ route('stock.movements') }}" class="row g-3">
                                <div class="col-md-2">
                                    <label class="form-label">Tedarikçi</label>
                                    <select name="supplier_id" class="form-select">
                                        <option value="">Tümü</option>
                                        @foreach($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" 
                                                    {{ request('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                                {{ $supplier->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Barcode</label>
                                    <input type="text" name="barcode_search" class="form-control" 
                                           placeholder="Barcode ara..." 
                                           value="{{ request('barcode_search') }}"
                                           id="barcodeSearchInput">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Tarih Başlangıç</label>
                                    <input type="date" name="date_from" class="form-control" 
                                           value="{{ request('date_from') }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Tarih Bitiş</label>
                                    <input type="date" name="date_to" class="form-control" 
                                           value="{{ request('date_to') }}">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="bi bi-search"></i> Filtrele
                                        </button>
                                        <a href="{{ route('stock.movements') }}" class="btn btn-secondary btn-sm">
                                            <i class="bi bi-x-circle"></i> Temizle
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    @if($movements->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tarih</th>
                                        <th>Barcode</th>
                                        <th>Miktar</th>
                                        <th>Birim Fiyat</th>
                                        <th>Toplam</th>
                                        <th>Notlar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($movements as $movement)
                                        <tr>
                                            <td>{{ $movement->id }}</td>
                                            <td>
                                                <strong>{{ $movement->movement_date->format('d.m.Y') }}</strong>
                                                <br><small class="text-muted">{{ $movement->created_at->format('H:i') }}</small>
                                            </td>
                                            <td>
                                                <strong>{{ $movement->barcode->barcode }}</strong>
                                                <br><small class="text-muted">
                                                    {{ $movement->barcode->product_type === 'product' ? 'Ürün' : 'Varyant' }}
                                                    ({{ $movement->barcode->product_id }})
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-success">{{ $movement->quantity }}</span>
                                            </td>
                                            <td>
                                                <strong>{{ number_format($movement->unit_cost, 2) }} ₺</strong>
                                            </td>
                                            <td>
                                                <strong class="text-primary">{{ number_format($movement->total_cost, 2) }} ₺</strong>
                                            </td>
                                            <td>
                                                @if($movement->notes)
                                                    <small class="text-muted">{{ Str::limit($movement->notes, 50) }}</small>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Özet Bilgiler -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Özet Bilgiler</h6>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <strong>Toplam Hareket:</strong> {{ $movements->total() }}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>Toplam Miktar:</strong> {{ $movements->sum('quantity') }}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>Toplam Maliyet:</strong> {{ number_format($movements->sum('total_cost'), 2) }} ₺
                                            </div>
                                            <div class="col-md-3">
                                                <strong>Ortalama Birim Maliyet:</strong> 
                                                @php
                                                    $totalQuantity = $movements->sum('quantity');
                                                    $totalCost = $movements->sum('total_cost');
                                                    $avgCost = $totalQuantity > 0 ? $totalCost / $totalQuantity : 0;
                                                @endphp
                                                {{ number_format($avgCost, 2) }} ₺
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $movements->appends(request()->query())->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="bi bi-arrow-left-right display-1 text-muted"></i>
                            <h4 class="mt-3 text-muted">Henüz tedarikçi hareketi bulunmuyor</h4>
                            <p class="text-muted">İlk stok girişinizi yapmak için aşağıdaki butona tıklayın.</p>
                            <a href="{{ route('stock.entry') }}" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> İlk Stok Girişi
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 

@push('scripts')
<script>
$(document).ready(function() {
    // Sayfa yüklendiğinde barcode input'una focus ol
    $('#barcodeSearchInput').focus();
});
</script>
@endpush 