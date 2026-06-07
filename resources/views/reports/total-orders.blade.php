@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="fas fa-chart-line me-2"></i>{{ $reportData['report_type'] }}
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
        <div class="col-md-4">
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

        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Yerel Siparişler</h6>
                            <h3 class="mb-0">{{ $reportData['local_orders_count'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-store fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="card-title">Shopier Siparişleri</h6>
                            <h3 class="mb-0">{{ $reportData['shopier_orders_count'] }}</h3>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-globe fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detaylı Günlük Tablo -->
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-table me-2"></i>
                        @switch($reportData['time_interval'])
                            @case('daily')
                                Günlük Sipariş Detayları
                                @break
                            @case('weekly')
                                Haftalık Sipariş Detayları
                                @break
                            @case('monthly')
                                Aylık Sipariş Detayları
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
                                            <th style="width: 15%">Tarih</th>
                                            <th style="width: 10%">Gün</th>
                                            @break
                                        @case('weekly')
                                            <th style="width: 15%">Hafta</th>
                                            <th style="width: 15%">Başlangıç</th>
                                            <th style="width: 15%">Bitiş</th>
                                            @break
                                        @case('monthly')
                                            <th style="width: 20%">Ay</th>
                                            @break
                                    @endswitch
                                    <th style="width: 12%">Yerel Sipariş</th>
                                    <th style="width: 12%">Shopier Sipariş</th>
                                    <th style="width: 12%">Toplam Sipariş</th>
                                    <th style="width: 12%">Toplam Gelir</th>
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
                                            <span class="badge bg-primary">{{ $data['local_orders_count'] }}</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success">{{ $data['shopier_orders_count'] }}</span>
                                        </td>
                                        <td>
                                            <strong class="text-dark">{{ $data['total_orders_count'] }}</strong>
                                        </td>
                                        <td>
                                            <strong class="text-success">{{ number_format($data['total_revenue'], 2) }} ₺</strong>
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
                                        <span class="badge bg-primary">{{ $reportData['local_orders_count'] }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success">{{ $reportData['shopier_orders_count'] }}</span>
                                    </td>
                                    <td>
                                        <strong>{{ $reportData['total_orders_count'] }}</strong>
                                    </td>
                                    <td>
                                        <strong class="text-success">{{ number_format($reportData['total_revenue'], 2) }} ₺</strong>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- İade Bilgileri -->
    @if($reportData['refunds_count'] > 0)
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-undo me-2"></i>İade Bilgileri
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <strong>Toplam İade Sayısı:</strong>
                            <h4 class="text-warning">{{ $reportData['refunds_count'] }}</h4>
                        </div>
                        <div class="col-md-4">
                            <strong>Toplam İade Tutarı:</strong>
                            <h4 class="text-danger">
                                {{ number_format($reportData['local_refunds'] + $reportData['shopier_refunds'], 2) }} ₺
                            </h4>
                        </div>
                        <div class="col-md-4">
                            <strong>Net Toplam Gelir:</strong>
                            <h4 class="text-success">
                                {{ number_format($reportData['total_revenue'], 2) }} ₺
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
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
