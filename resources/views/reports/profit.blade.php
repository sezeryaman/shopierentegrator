@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="fas fa-chart-line me-2"></i>{{ $reportData['report_type'] }} Raporu
        </h2>
        <div>
            <a href="{{ route('reports.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Geri Dön
            </a>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print me-2"></i>Yazdır
            </button>
        </div>
    </div>

    <!-- Rapor Bilgileri -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>Rapor Bilgileri
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>Başlangıç:</strong> {{ \Carbon\Carbon::parse($reportData['date_from'])->format('d.m.Y') }}
                        </div>
                        <div class="col-md-3">
                            <strong>Bitiş:</strong> {{ \Carbon\Carbon::parse($reportData['date_to'])->format('d.m.Y') }}
                        </div>
                        <div class="col-md-3">
                            <strong>Zaman Aralığı:</strong>
                            @switch($reportData['time_interval'])
                                @case('daily')
                                    <span class="badge bg-primary">Günlük</span>
                                    @break
                                @case('weekly')
                                    <span class="badge bg-success">Haftalık</span>
                                    @break
                                @case('monthly')
                                    <span class="badge bg-info">Aylık</span>
                                    @break
                            @endswitch
                        </div>
                        <div class="col-md-3">
                            <strong>Toplam Sipariş:</strong> <span class="badge bg-success">{{ $reportData['total_orders_count'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Özet Kartları -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Toplam Gelir</h6>
                            <h3 class="mb-0">{{ number_format($reportData['total_revenue'], 2) }} ₺</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-money-bill-wave fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Toplam Maliyet</h6>
                            <h3 class="mb-0">{{ number_format($reportData['total_cost'], 2) }} ₺</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-coins fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Net Kar</h6>
                            <h3 class="mb-0">{{ number_format($reportData['net_profit'], 2) }} ₺</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-chart-line fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Kar Marjı</h6>
                            <h3 class="mb-0">{{ number_format($reportData['profit_margin'], 2) }}%</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-percentage fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detaylı Günlük Kar Tablosu -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-table me-2"></i>
                        @switch($reportData['time_interval'])
                            @case('daily')
                                Günlük Kar Detayları
                                @break
                            @case('weekly')
                                Haftalık Kar Detayları
                                @break
                            @case('monthly')
                                Aylık Kar Detayları
                                @break
                        @endswitch
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    @switch($reportData['time_interval'])
                                        @case('daily')
                                            <th style="width: 12%">Tarih</th>
                                            <th style="width: 8%">Gün</th>
                                            @break
                                        @case('weekly')
                                            <th style="width: 12%">Hafta</th>
                                            <th style="width: 12%">Başlangıç</th>
                                            <th style="width: 12%">Bitiş</th>
                                            @break
                                        @case('monthly')
                                            <th style="width: 15%">Ay</th>
                                            @break
                                    @endswitch
                                    <th style="width: 10%">Toplam Sipariş</th>
                                    <th style="width: 12%">Toplam Gelir</th>
                                    <th style="width: 12%">Toplam Maliyet</th>
                                    <th style="width: 12%">Net Kar</th>
                                    <th style="width: 10%">Kar Marjı</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reportData['detailed_data'] as $key => $data)
                                    <tr>
                                        @switch($reportData['time_interval'])
                                            @case('daily')
                                                <td>
                                                    <strong>{{ \Carbon\Carbon::parse($data['date'])->format('d.m.Y') }}</strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary">{{ \Carbon\Carbon::parse($data['date'])->locale('tr')->translatedFormat('l') }}</span>
                                                </td>
                                                @break
                                            @case('weekly')
                                                <td>
                                                    <strong>{{ $key }}</strong>
                                                </td>
                                                <td>{{ \Carbon\Carbon::parse($data['week_start'])->format('d.m.Y') }}</td>
                                                <td>{{ \Carbon\Carbon::parse($data['week_end'])->format('d.m.Y') }}</td>
                                                @break
                                            @case('monthly')
                                                <td>
                                                    <strong>{{ \Carbon\Carbon::parse($data['month'] . '-01')->locale('tr')->translatedFormat('F Y') }}</strong>
                                                </td>
                                                @break
                                        @endswitch
                                        <td>
                                            <span class="badge bg-primary">{{ $data['total_orders_count'] }}</span>
                                        </td>
                                        <td>
                                            <strong class="text-success">{{ number_format($data['total_revenue'], 2) }} ₺</strong>
                                        </td>
                                        <td>
                                            <span class="text-danger">{{ number_format($data['total_cost'], 2) }} ₺</span>
                                        </td>
                                        <td>
                                            <strong class="{{ $data['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ number_format($data['net_profit'], 2) }} ₺
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="badge {{ $data['profit_margin'] >= 0 ? 'bg-success' : 'bg-danger' }}">
                                                {{ number_format($data['profit_margin'], 2) }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr class="fw-bold">
                                    <td colspan="{{ $reportData['time_interval'] === 'daily' ? 2 : ($reportData['time_interval'] === 'weekly' ? 3 : 1) }}">
                                        <strong>TOPLAM</strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ $reportData['total_orders_count'] }}</span>
                                    </td>
                                    <td>
                                        <strong class="text-success">{{ number_format($reportData['total_revenue'], 2) }} ₺</strong>
                                    </td>
                                    <td>
                                        <span class="text-danger">{{ number_format($reportData['total_cost'], 2) }} ₺</span>
                                    </td>
                                    <td>
                                        <strong class="{{ $reportData['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ number_format($reportData['net_profit'], 2) }} ₺
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="badge {{ $reportData['profit_margin'] >= 0 ? 'bg-success' : 'bg-danger' }}">
                                            {{ number_format($reportData['profit_margin'], 2) }}%
                                        </span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sipariş Dağılımı -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-store me-2"></i>Yerel Siparişler
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Sipariş Sayısı:</strong>
                            <h4 class="text-primary">{{ $reportData['local_orders_count'] }}</h4>
                        </div>
                        <div class="col-md-6">
                            <strong>Net Gelir:</strong>
                            <h4 class="text-info">
                                {{ number_format($reportData['net_local_revenue'], 2) }} ₺
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-globe me-2"></i>Shopier Siparişleri
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <strong>Sipariş Sayısı:</strong>
                            <h4 class="text-primary">{{ $reportData['shopier_orders_count'] }}</h4>
                        </div>
                        <div class="col-md-6">
                            <strong>Net Gelir:</strong>
                            <h4 class="text-info">
                                {{ number_format($reportData['net_shopier_revenue'], 2) }} ₺
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .btn, .d-flex {
        display: none !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    .table-responsive {
        overflow: visible !important;
    }
}

.table th {
    white-space: nowrap;
}

.badge {
    font-size: 0.9em;
}
</style>
@endsection
