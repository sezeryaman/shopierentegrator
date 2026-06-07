@extends('layouts.app')

@section('title', 'Optimizasyon')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endpush

@section('content')
<div class="container-fluid">

    {{-- Cron Durumu & Kontrol --}}
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Otomatik Optimizasyon</h5>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="cronToggle" {{ $cronEnabled ? 'checked' : '' }}>
                <label class="form-check-label" for="cronToggle" id="cronToggleLabel">{{ $cronEnabled ? 'Aktif' : 'Devre Dışı' }}</label>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <span class="text-muted">Zamanlama:</span>
                        <strong>Her gün gece 00:00'da</strong>
                    </div>
                    <div class="mb-3">
                        <span class="text-muted">Son Çalışma:</span>
                        @if($lastRun)
                            <strong>{{ $lastRun->started_at->format('d.m.Y H:i') }}</strong>
                            @if($lastRun->status === 'completed')
                                <span class="badge bg-success ms-1">Başarılı</span>
                            @elseif($lastRun->status === 'failed')
                                <span class="badge bg-danger ms-1">Hatalı</span>
                            @else
                                <span class="badge bg-warning ms-1">Devam Ediyor</span>
                            @endif
                            @if($lastRun->duration)
                                <small class="text-muted ms-1">({{ $lastRun->duration }})</small>
                            @endif
                        @else
                            <span class="text-muted">Henüz çalışmadı</span>
                        @endif
                    </div>
                    @if($lastRun && $lastRun->status === 'completed')
                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <span><i class="bi bi-search me-1"></i>{{ $lastRun->total_scanned }} taranan</span>
                        <span><i class="bi bi-plus-circle me-1"></i>{{ $lastRun->total_synced }} yeni</span>
                        <span><i class="bi bi-arrow-repeat me-1"></i>{{ $lastRun->total_updated }} güncellenen</span>
                        <span><i class="bi bi-upc me-1"></i>{{ $lastRun->total_barcodes_assigned }} barkod</span>
                        <span><i class="bi bi-trash me-1"></i>{{ $lastRun->total_cleaned }} temizlenen</span>
                        <span><i class="bi bi-cart-check me-1"></i>Shopier: {{ $lastRun->details['orders_api_total'] ?? 0 }} sipariş ({{ $lastRun->details['orders_synced'] ?? 0 }} yeni)</span>
                    </div>
                    @endif
                </div>
                <div class="col-md-6">
                    <div class="alert alert-light border mb-3">
                        <small>
                            <strong>Optimizasyon şunları yapar:</strong>
                            <ol class="mb-0 mt-1 ps-3">
                                <li>Barcodes tablosunu yedekler</li>
                                <li>Shopier'dan tüm ürünleri senkronize eder</li>
                                <li>Yeni ürün/varyantlara barkod atar</li>
                                <li>API'de olmayan ürünleri temizler</li>
                                <li>Shopier siparişlerini veritabanına senkronize eder</li>
                            </ol>
                        </small>
                    </div>
                    <button id="runNowBtn" class="btn btn-primary w-100">
                        <i class="bi bi-play-fill me-1"></i>Şimdi Çalıştır
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Canlı İlerleme --}}
    <div id="progressSection" class="card mb-4" style="display: none;">
        <div class="card-header">
            <h5 class="mb-0">
                <i id="progressSpinner" class="bi bi-arrow-repeat me-2" style="animation: spin 1s linear infinite;"></i>
                Optimizasyon İlerlemesi
            </h5>
        </div>
        <div class="card-body">
            <div class="progress mb-2" style="height: 24px;">
                <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%">
                    <span id="progressPercent">0%</span>
                </div>
            </div>
            <div class="d-flex justify-content-between mb-1">
                <small id="progressMessage" class="text-muted"></small>
                <small id="progressTime" class="text-muted"></small>
            </div>
            <div id="progressSteps" class="d-flex flex-wrap gap-2 mt-2">
                <span id="stepBackup" class="badge bg-secondary">Yedek</span>
                <span id="stepSync" class="badge bg-secondary">Senkronizasyon</span>
                <span id="stepBarcode" class="badge bg-secondary">Barkod</span>
                <span id="stepCleanup" class="badge bg-secondary">Temizlik</span>
                <span id="stepOrders_sync" class="badge bg-secondary">Sipariş</span>
            </div>
            <div id="progressStats" class="mt-2 small text-muted"></div>
        </div>
    </div>

    {{-- Çalışma Geçmişi --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-journal-text me-2"></i>Çalışma Geçmişi</h5>
            <button id="refreshHistoryBtn" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-clockwise me-1"></i>Yenile
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tarih</th>
                            <th>Tetikleme</th>
                            <th>Durum</th>
                            <th>Süre</th>
                            <th>Taranan</th>
                            <th>Yeni</th>
                            <th>Güncellenen</th>
                            <th>Barkod</th>
                            <th>Temizlenen</th>
                            <th>Sipariş</th>
                        </tr>
                    </thead>
                    <tbody id="historyBody">
                        <tr><td colspan="10" class="text-center text-muted py-3">Yükleniyor...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<style>
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
</style>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
$(document).ready(function() {
    let progressInterval = null;

    loadHistory();
    checkProgress();

    // Cron Toggle
    $('#cronToggle').change(function() {
        const toggle = $(this);
        toggle.prop('disabled', true);
        $.post('{{ route("optimization.toggle-cron") }}', { _token: '{{ csrf_token() }}' })
            .done(function(r) {
                $('#cronToggleLabel').text(r.enabled ? 'Aktif' : 'Devre Dışı');
                showToast(r.success ? 'success' : 'error', r.message);
            })
            .fail(xhr => showToast('error', xhr.responseJSON?.message || 'Hata'))
            .always(() => toggle.prop('disabled', false));
    });

    // Run Now
    $('#runNowBtn').click(async function() {
        const btn = $(this);
        const confirm = await Swal.fire({
            title: 'Optimizasyonu Başlat',
            text: 'Tüm optimizasyon adımları sırayla çalıştırılacak. Devam etmek istiyor musunuz?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Evet, Başlat',
            cancelButtonText: 'İptal',
            confirmButtonColor: '#0d6efd'
        });
        if (!confirm.isConfirmed) return;

        btn.prop('disabled', true);
        $.post('{{ route("optimization.run") }}', { _token: '{{ csrf_token() }}' })
            .done(function(r) {
                if (r.success) {
                    showToast('success', r.message);
                    startPolling();
                } else {
                    showToast('error', r.message);
                }
            })
            .fail(xhr => showToast('error', xhr.responseJSON?.message || 'Hata'))
            .always(() => btn.prop('disabled', false));
    });

    // Refresh history
    $('#refreshHistoryBtn').click(() => loadHistory());

    // Progress polling
    function startPolling() {
        $('#progressSection').show();
        progressInterval = setInterval(checkProgress, 2000);
    }

    function stopPolling() {
        if (progressInterval) { clearInterval(progressInterval); progressInterval = null; }
    }

    function checkProgress() {
        $.get('{{ route("optimization.progress") }}', function(r) {
            if (!r.success) return;
            const d = r.data;
            $('#progressSection').show();
            updateProgressUI(d);

            if (d.status === 'completed') {
                stopPolling();
                showToast('success', 'Optimizasyon tamamlandı!');
                loadHistory();
            } else if (d.status === 'failed') {
                stopPolling();
                showToast('error', d.message || 'Optimizasyon hatası');
                loadHistory();
            } else if (d.status === 'running' && !progressInterval) {
                startPolling();
            }
        });
    }

    function updateProgressUI(d) {
        $('#progressBar').css('width', d.progress + '%');
        $('#progressPercent').text(d.progress + '%');
        $('#progressMessage').text(d.message);

        // Step badges
        const stepIds = { backup: 'stepBackup', sync: 'stepSync', barcode: 'stepBarcode', cleanup: 'stepCleanup', orders_sync: 'stepOrders_sync' };
        const steps = ['backup', 'sync', 'barcode', 'cleanup', 'orders_sync'];
        const currentIdx = steps.indexOf(d.step);

        steps.forEach((s, i) => {
            const el = $('#' + (stepIds[s] || ('step' + s.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()).replace(/\s/g, ''))));
            if (el.length && i < currentIdx) {
                el.removeClass('bg-secondary bg-primary bg-danger').addClass('bg-success');
            } else if (el.length && i === currentIdx) {
                el.removeClass('bg-secondary bg-success bg-danger').addClass('bg-primary');
            } else if (el.length) {
                el.removeClass('bg-primary bg-success bg-danger').addClass('bg-secondary');
            }
        });

        if (d.status === 'completed') {
            steps.forEach(s => {
                const id = stepIds[s];
                if (id) $('#' + id).removeClass('bg-secondary bg-primary bg-danger').addClass('bg-success');
            });
            $('#progressBar').removeClass('progress-bar-animated bg-primary').addClass('bg-success');
            $('#progressSpinner').css('animation', 'none');
        } else if (d.status === 'failed') {
            $('#progressBar').removeClass('progress-bar-animated bg-primary').addClass('bg-danger');
            $('#progressSpinner').css('animation', 'none');
            if (currentIdx >= 0 && stepIds[steps[currentIdx]]) {
                $('#' + stepIds[steps[currentIdx]]).removeClass('bg-primary bg-secondary bg-success').addClass('bg-danger');
            }
        }

        // Time
        if (d.started_at) {
            const s = Math.floor((new Date() - new Date(d.started_at)) / 1000);
            $('#progressTime').text(Math.floor(s/60) > 0 ? Math.floor(s/60) + 'dk ' + (s%60) + 's' : s + 's');
        }

        // Stats
        let stats = [];
        if (d.scanned) stats.push('Taranan: ' + d.scanned);
        if (d.synced !== undefined) stats.push('Yeni: ' + d.synced);
        if (d.updated !== undefined) stats.push('Güncellenen: ' + d.updated);
        if (d.current_page && d.total_pages) stats.push('Sayfa: ' + d.current_page + '/' + d.total_pages);
        $('#progressStats').text(stats.join(' | '));
    }

    // History
    function loadHistory() {
        $.get('{{ route("optimization.history") }}', function(r) {
            if (!r.success) return;
            const body = $('#historyBody').empty();
            if (r.data.length === 0) {
                body.append('<tr><td colspan="10" class="text-center text-muted py-3">Henüz çalışma kaydı yok</td></tr>');
                return;
            }
            r.data.forEach(run => {
                const statusBadge = run.status === 'completed'
                    ? '<span class="badge bg-success">Başarılı</span>'
                    : run.status === 'failed'
                    ? '<span class="badge bg-danger">Hatalı</span>'
                    : '<span class="badge bg-warning">Devam Ediyor</span>';
                const triggerBadge = run.trigger_type === 'cron'
                    ? '<span class="badge bg-secondary">Cron</span>'
                    : '<span class="badge bg-primary">Manuel</span>';
                const date = new Date(run.started_at);
                const dateStr = date.toLocaleDateString('tr-TR') + ' ' + date.toLocaleTimeString('tr-TR', {hour:'2-digit', minute:'2-digit'});

                const details = run.details || {};
                const ordersApi = details.orders_api_total != null ? details.orders_api_total : '-';
                const ordersSynced = details.orders_synced != null ? details.orders_synced : '-';
                const ordersCell = (ordersApi !== '-' || ordersSynced !== '-') ? (ordersSynced + ' / ' + ordersApi) : '-';
                body.append(`<tr>
                    <td>${dateStr}</td>
                    <td>${triggerBadge}</td>
                    <td>${statusBadge}</td>
                    <td>${run.duration || '-'}</td>
                    <td>${run.total_scanned}</td>
                    <td>${run.total_synced}</td>
                    <td>${run.total_updated}</td>
                    <td>${run.total_barcodes_assigned}</td>
                    <td>${run.total_cleaned}</td>
                    <td title="Yeni / API'den gelen">${ordersCell}</td>
                </tr>`);
            });
        });
    }

    function showToast(type, msg) {
        Swal.fire({ text: msg, icon: type, toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });
    }
});
</script>
@endpush
