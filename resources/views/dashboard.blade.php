@extends('layouts.app')

@section('content')
<!-- Welcome Banner -->
<div class="welcome-banner">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2>Hoş Geldiniz, {{ Auth::user()->name }}!</h2>
            <p>Shopier Yönetim Paneli &mdash; {{ now()->translatedFormat('d F Y, l') }}</p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            @if(!empty($generatedAt))
                <span class="text-muted" style="font-size: 0.75rem;">
                    <i class="bi bi-clock me-1"></i>Rapor: {{ \Carbon\Carbon::parse($generatedAt)->format('d.m.Y H:i') }}
                </span>
            @endif
            <a href="{{ route('dashboard.refresh') }}" class="btn btn-light btn-sm" title="Raporu Yenile">
                <i class="bi bi-arrow-clockwise me-1"></i> Yenile
            </a>
            <a href="{{ route('orders.create') }}" class="btn btn-light">
                <i class="bi bi-plus-circle me-1"></i> Yeni Sipariş
            </a>
            <a href="{{ route('products.create') }}" class="btn btn-light">
                <i class="bi bi-plus-circle me-1"></i> Yeni Ürün
            </a>
        </div>
    </div>
</div>

@if(session('status'))
    <div class="alert alert-success mt-3" style="font-size: 0.85rem;">
        <i class="bi bi-check-circle me-1"></i> {{ session('status') }}
    </div>
@endif

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-primary">
            <div class="stat-icon">
                <i class="bi bi-cart-check-fill"></i>
            </div>
            <div class="stat-value">{{ number_format($totalOrders) }}</div>
            <div class="stat-label">Toplam Sipariş</div>
            <div class="mt-2" style="font-size: 0.78rem; color: var(--text-secondary);">
                <i class="bi bi-calendar-event me-1"></i>Bugün: <strong>{{ $todayOrders }}</strong>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-success">
            <div class="stat-icon">
                <i class="bi bi-currency-exchange"></i>
            </div>
            <div class="stat-value">{{ number_format($totalRevenue, 0, ',', '.') }} <small style="font-size: 0.5em;">TL</small></div>
            <div class="stat-label">Net Gelir</div>
            <div class="mt-2" style="font-size: 0.78rem; color: var(--text-secondary);">
                <i class="bi bi-calendar-event me-1"></i>Bugün: <strong>{{ number_format($todayRevenue, 0, ',', '.') }} TL</strong>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-warning">
            <div class="stat-icon">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div class="stat-value">{{ number_format($totalProducts) }}</div>
            <div class="stat-label">Toplam Ürün</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card stat-danger">
            <div class="stat-icon">
                <i class="bi bi-arrow-return-left"></i>
            </div>
            <div class="stat-value">{{ number_format($totalRefunds, 0, ',', '.') }} <small style="font-size: 0.5em;">TL</small></div>
            <div class="stat-label">Toplam İade</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>Aylık Gelir, İade & Sipariş</h5>
            </div>
            <div class="card-body">
                <div class="chart-container" style="height: 320px;">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart-fill me-2"></i>Sipariş Durumları</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div class="chart-container" style="max-width: 280px;">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Second Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Ödeme Yöntemleri</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div class="chart-container" style="max-width: 280px;">
                    <canvas id="paymentChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-shop me-2"></i>Platform Gelirleri (Net)</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div class="chart-container" style="max-width: 280px;">
                    <canvas id="platformChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Son Siparişler</h5>
                <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-primary">
                    Tümünü Gör <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Müşteri</th>
                                <th>Durum</th>
                                <th>Ödeme</th>
                                <th>Tutar</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentOrders as $order)
                            <tr>
                                <td>
                                    @if($order['route'] ?? null)
                                        <a href="{{ $order['route'] }}" class="fw-semibold text-decoration-none">#{{ $order['id'] }}</a>
                                    @else
                                        <span class="fw-semibold">#{{ $order['id'] }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $order['customer_name'] }}
                                    @if($order['source'] ?? null)
                                        @php
                                            $sourceLabels = ['shopier' => 'Shopier', 'store' => 'Mağaza', 'internet' => 'İnternet'];
                                        @endphp
                                        <small class="text-muted d-block" style="font-size: 0.7rem;">{{ $sourceLabels[$order['source']] ?? $order['source'] }}</small>
                                    @endif
                                </td>
                                <td>
                                    @if($order['status'] === 'fulfilled')
                                        <span class="badge bg-success">Tamamlandı</span>
                                    @elseif($order['status'] === 'cancelled')
                                        <span class="badge bg-danger">İptal</span>
                                    @else
                                        <span class="badge bg-warning">Bekliyor</span>
                                    @endif
                                </td>
                                <td>
                                    @if($order['is_paid'])
                                        <span class="badge bg-success">Ödendi</span>
                                    @else
                                        <span class="badge bg-danger">Ödenmedi</span>
                                    @endif
                                </td>
                                <td class="fw-semibold">{{ number_format($order['total'], 2, ',', '.') }} TL</td>
                                <td class="text-muted">{{ $order['date'] ? \Carbon\Carbon::parse($order['date'])->format('d.m.Y') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Henüz sipariş bulunmuyor.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row g-3">
    <div class="col-12">
        <h5 class="mb-3"><i class="bi bi-lightning-charge me-2"></i>Hızlı İşlemler</h5>
    </div>
    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('orders.create') }}" class="quick-action-card">
            <div class="action-icon" style="background: var(--success-bg); color: var(--success);">
                <i class="bi bi-cart-plus-fill"></i>
            </div>
            <div>
                <div class="action-text">Yeni Sipariş</div>
                <div class="action-desc">Sipariş oluştur</div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('products.create') }}" class="quick-action-card">
            <div class="action-icon" style="background: var(--primary-bg); color: var(--primary);">
                <i class="bi bi-plus-square-fill"></i>
            </div>
            <div>
                <div class="action-text">Yeni Ürün</div>
                <div class="action-desc">Ürün ekle</div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('reports.index') }}" class="quick-action-card">
            <div class="action-icon" style="background: var(--info-bg); color: var(--info);">
                <i class="bi bi-bar-chart-line-fill"></i>
            </div>
            <div>
                <div class="action-text">Raporlar</div>
                <div class="action-desc">Detaylı raporlar</div>
            </div>
        </a>
    </div>
    <div class="col-sm-6 col-lg-3">
        <a href="{{ route('shopier.products.grouped') }}" class="quick-action-card">
            <div class="action-icon" style="background: var(--warning-bg); color: var(--warning);">
                <i class="bi bi-collection-fill"></i>
            </div>
            <div>
                <div class="action-text">Ürün Kataloğu</div>
                <div class="action-desc">Katalogları görüntüle</div>
            </div>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var fontFamily = "'Inter', sans-serif";

    Chart.defaults.font.family = fontFamily;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#64748b';

    // Revenue & Orders Chart
    var revenueCtx = document.getElementById('revenueChart').getContext('2d');
    new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode($months->pluck('month')) !!},
            datasets: [
                {
                    label: 'Net Gelir (TL)',
                    data: {!! json_encode($months->pluck('revenue')) !!},
                    backgroundColor: 'rgba(79, 70, 229, 0.15)',
                    borderColor: '#4f46e5',
                    borderWidth: 2,
                    borderRadius: 6,
                    yAxisID: 'y'
                },
                {
                    label: 'İade (TL)',
                    data: {!! json_encode($months->pluck('refund')) !!},
                    backgroundColor: 'rgba(239, 68, 68, 0.15)',
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    borderRadius: 6,
                    yAxisID: 'y'
                },
                {
                    label: 'Sipariş Adedi',
                    data: {!! json_encode($months->pluck('order_count')) !!},
                    type: 'line',
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: '#10b981',
                    tension: 0.3,
                    fill: true,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'top',
                    labels: { usePointStyle: true, padding: 20 }
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    position: 'left',
                    beginAtZero: true,
                    grid: { color: 'rgba(0,0,0,0.04)' },
                    ticks: {
                        callback: function(v) { return v.toLocaleString('tr-TR') + ' TL'; }
                    }
                },
                y1: {
                    type: 'linear',
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    ticks: {
                        stepSize: 1,
                        callback: function(v) { return v + ' adet'; }
                    }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });

    // Status Doughnut Chart
    var statusCtx = document.getElementById('statusChart').getContext('2d');
    var statusData = @json($statusCounts);
    var statusLabelsMap = {
        'fulfilled': 'Tamamlandı',
        'unfulfilled': 'Bekliyor',
        'cancelled': 'İptal',
        'pending': 'Beklemede'
    };
    var statusColors = {
        'fulfilled': '#10b981',
        'unfulfilled': '#f59e0b',
        'cancelled': '#ef4444',
        'pending': '#3b82f6'
    };
    var sLabels = Object.keys(statusData).map(function(k) { return statusLabelsMap[k] || k; });
    var sValues = Object.values(statusData);
    var sColors = Object.keys(statusData).map(function(k) { return statusColors[k] || '#94a3b8'; });

    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: sLabels,
            datasets: [{
                data: sValues,
                backgroundColor: sColors,
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 15 }
                }
            }
        }
    });

    // Payment Methods Pie Chart
    var paymentCtx = document.getElementById('paymentChart').getContext('2d');
    var paymentData = @json($mergedPayments);
    var pLabels = Object.keys(paymentData);
    var pValues = Object.values(paymentData);
    var pColors = ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899'];

    new Chart(paymentCtx, {
        type: 'doughnut',
        data: {
            labels: pLabels,
            datasets: [{
                data: pValues,
                backgroundColor: pColors.slice(0, pLabels.length),
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 15 }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            var total = ctx.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                            var pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                            return ctx.label + ': ' + ctx.parsed.toLocaleString('tr-TR') + ' TL (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });

    // Platform Distribution Chart
    var platformCtx = document.getElementById('platformChart').getContext('2d');
    var platformData = @json($platformCounts);
    var platformLabelsMap = {
        'shopier': 'Shopier',
        'store': 'Mağaza',
        'internet': 'İnternet'
    };
    var platformColorsMap = {
        'shopier': '#4f46e5',
        'store': '#10b981',
        'internet': '#f59e0b'
    };
    var plLabels = Object.keys(platformData).map(function(k) { return platformLabelsMap[k] || k; });
    var plValues = Object.values(platformData);
    var plColors = Object.keys(platformData).map(function(k) { return platformColorsMap[k] || '#94a3b8'; });

    new Chart(platformCtx, {
        type: 'doughnut',
        data: {
            labels: plLabels,
            datasets: [{
                data: plValues,
                backgroundColor: plColors,
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 15 }
                },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            var total = ctx.dataset.data.reduce(function(a, b) { return a + b; }, 0);
                            var pct = total > 0 ? ((ctx.parsed / total) * 100).toFixed(1) : 0;
                            return ctx.label + ': ' + ctx.parsed.toLocaleString('tr-TR') + ' TL (' + pct + '%)';
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush
