@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            <i class="fas fa-chart-bar me-2"></i>Raporlama
        </h2>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cog me-2"></i>Rapor Oluştur
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('reports.generate') }}" method="POST" id="reportForm">
                        @csrf

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="report_type" class="form-label">Rapor Türü</label>
                                <select name="report_type" id="report_type" class="form-select" required>
                                    <option value="">Rapor türü seçin</option>
                                    <option value="total_orders">Toplam Sipariş Raporu</option>
                                    <option value="profit_calculation">Kar Hesaplama</option>
                                    <option value="total_stock">Toplam Mal Raporu</option>
                                </select>
                            </div>

                            <div class="col-md-6" id="time_interval_wrapper">
                                <label for="time_interval" class="form-label">Zaman Aralığı</label>
                                <select name="time_interval" id="time_interval" class="form-select">
                                    <option value="">Zaman aralığı seçin</option>
                                    <option value="daily">Günlük</option>
                                    <option value="weekly">Haftalık</option>
                                    <option value="monthly">Aylık</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3" id="date_range_wrapper">
                            <div class="col-md-6">
                                <label for="date_from" class="form-label">Başlangıç Tarihi</label>
                                <input type="date" name="date_from" id="date_from" class="form-control"
                                       value="{{ old('date_from', now()->subMonth()->format('Y-m-d')) }}">
                            </div>

                            <div class="col-md-6">
                                <label for="date_to" class="form-label">Bitiş Tarihi</label>
                                <input type="date" name="date_to" id="date_to" class="form-control"
                                       value="{{ old('date_to', now()->format('Y-m-d')) }}">
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-chart-line me-2"></i>Rapor Oluştur
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Hızlı Raporlar -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-bolt me-2"></i>Hızlı Raporlar
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <div class="d-grid">
                                <button type="button" class="btn btn-outline-primary quick-report"
                                        data-report="total_orders" data-interval="daily" data-days="7">
                                    <i class="fas fa-calendar-day me-2"></i>Son 7 Gün
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="d-grid">
                                <button type="button" class="btn btn-outline-success quick-report"
                                        data-report="total_orders" data-interval="weekly" data-days="30">
                                    <i class="fas fa-calendar-week me-2"></i>Son 4 Hafta
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="d-grid">
                                <button type="button" class="btn btn-outline-info quick-report"
                                        data-report="total_orders" data-interval="monthly" data-days="90">
                                    <i class="fas fa-calendar-alt me-2"></i>Son 3 Ay
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-info-circle me-2"></i>Rapor Türleri
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6 class="text-primary">Toplam Sipariş Raporu</h6>
                        <p class="text-muted small mb-0">
                            Belirtilen tarih aralığındaki tamamlanan siparişlerin toplam gelirini hesaplar.
                        </p>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-success">Kar Hesaplama</h6>
                        <p class="text-muted small mb-0">
                            Belirtilen tarih aralığındaki tamamlanan siparişlerin net karını hesaplar (gelir - maliyet).
                        </p>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-info">Toplam Mal Raporu</h6>
                        <p class="text-muted small mb-0">
                            Elimdeki stok sayısı olan ürünlerin toplam adeti ve satış fiyatlarının toplamını gösterir.
                        </p>
                    </div>
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-clock me-2"></i>Zaman Aralıkları
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <h6 class="text-warning">Günlük</h6>
                        <p class="text-muted small mb-0">
                            Her gün için ayrı ayrı sipariş sayısı ve gelir bilgilerini gösterir.
                        </p>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-info">Haftalık</h6>
                        <p class="text-muted small mb-0">
                            Her hafta için toplam sipariş sayısı ve gelir bilgilerini gösterir.
                        </p>
                    </div>
                    <div class="mb-3">
                        <h6 class="text-secondary">Aylık</h6>
                        <p class="text-muted small mb-0">
                            Her ay için toplam sipariş sayısı ve gelir bilgilerini gösterir.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const reportType = document.getElementById('report_type');
    const timeIntervalWrapper = document.getElementById('time_interval_wrapper');
    const timeInterval = document.getElementById('time_interval');
    const dateRangeWrapper = document.getElementById('date_range_wrapper');
    const dateFrom = document.getElementById('date_from');
    const dateTo = document.getElementById('date_to');

    // Rapor türüne göre alanları göster/gizle
    function toggleFields() {
        const selectedReportType = reportType.value;

        if (selectedReportType === 'total_stock') {
            // Toplam Mal Raporu için tarih ve zaman aralığı gizle
            timeIntervalWrapper.style.display = 'none';
            dateRangeWrapper.style.display = 'none';
            timeInterval.removeAttribute('required');
            dateFrom.removeAttribute('required');
            dateTo.removeAttribute('required');
        } else {
            // Diğer raporlar için tarih ve zaman aralığı göster
            timeIntervalWrapper.style.display = 'block';
            dateRangeWrapper.style.display = 'flex';
            timeInterval.setAttribute('required', 'required');
            dateFrom.setAttribute('required', 'required');
            dateTo.setAttribute('required', 'required');
        }
    }

    // İlk yüklemede kontrol et
    toggleFields();

    // Rapor türü değiştiğinde kontrol et
    reportType.addEventListener('change', toggleFields);

    // Tarih validasyonu
    dateFrom.addEventListener('change', function() {
        dateTo.min = this.value;
    });

    dateTo.addEventListener('change', function() {
        dateFrom.max = this.value;
    });

    // Hızlı rapor butonları
    document.querySelectorAll('.quick-report').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();

            const reportTypeValue = this.dataset.report;
            const interval = this.dataset.interval;
            const days = parseInt(this.dataset.days);

            // Tarihleri hesapla
            const endDate = new Date();
            const startDate = new Date();
            startDate.setDate(startDate.getDate() - days);

            // Form alanlarını doldur
            document.getElementById('report_type').value = reportTypeValue;
            document.getElementById('time_interval').value = interval;
            document.getElementById('date_from').value = startDate.toISOString().split('T')[0];
            document.getElementById('date_to').value = endDate.toISOString().split('T')[0];

            // Formu gönder
            document.getElementById('reportForm').submit();
        });
    });
});
</script>
@endsection
