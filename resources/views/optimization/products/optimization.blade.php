@extends('layouts.app')

@section('title', 'Ürün Optimizasyonu - Shopier')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
@endpush

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-sync-alt me-2"></i>
                        Ürün Optimizasyonu
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Ürün Optimizasyonu Kuralları</h6>
                                <ul class="mb-0">
                                    <li>Shopier API'den tüm ürünler çekilir</li>
                                    <li>Barcodes tablosunda olmayan ürünler eklenir</li>
                                    <li>Mevcut ürünlerin bilgileri güncellenir</li>
                                    <li>Ana ürünler ve varyantlar ayrı ayrı işlenir</li>
                                    <li>Her ürün için benzersiz barkod oluşturulur</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-grid gap-2">
                                <button id="syncBtn" class="btn btn-success btn-lg mb-2">
                                    <i class="fas fa-sync-alt me-2"></i>
                                    Shopier'dan Ürünleri Senkronize Et
                                </button>
                                <button id="cleanupBtn" class="btn btn-warning btn-lg mb-2">
                                    <i class="fas fa-trash-alt me-2"></i>
                                    Bulunamayan Ürünleri Temizle
                                </button>
                                <button id="checkResultsBtn" class="btn btn-info btn-lg mb-2">
                                    <i class="fas fa-search me-2"></i>
                                    Sonuçları Kontrol Et
                                </button>
                                <div id="progressSection" class="mt-3" style="display: none;">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <i class="fas fa-cog fa-spin me-2"></i>
                                                İşlem Durumu
                                            </h6>
                                            <div class="progress mb-2">
                                                <div id="progressBar" class="progress-bar" role="progressbar" style="width: 0%">
                                                    <span id="progressPercent">0%</span>
                                                </div>
                                            </div>
                                            <div id="progressText" class="text-muted small"></div>
                                            <div id="progressDetails" class="text-muted small mt-1"></div>
                                            <div id="progressTime" class="text-muted small mt-1"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div id="progressSection" class="mb-4" style="display: none;">
                        <div class="progress mb-2">
                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                                 role="progressbar" style="width: 0%"></div>
                        </div>
                        <div class="d-flex justify-content-between">
                            <small id="progressText">Hazırlanıyor...</small>
                            <small id="progressPercent">0%</small>
                        </div>
                    </div>

                    <!-- Results Section -->
                    <div id="resultsSection" style="display: none;">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h5 id="totalScanned">0</h5>
                                        <small class="text-muted">Kontrol Edilen</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success">
                                    <div class="card-body text-center text-white">
                                        <h5 id="totalSynced">0</h5>
                                        <small>İşlenen</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning">
                                    <div class="card-body text-center text-white">
                                        <h5 id="totalSkipped">0</h5>
                                        <small>İşlem Yapılmayan</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-danger">
                                    <div class="card-body text-center text-white">
                                        <h5 id="failedCount">0</h5>
                                        <small>Hata</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Products Table -->
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Ürün ID</th>
                                        <th>Ürün Adı</th>
                                        <th>Tip</th>
                                        <th>Kategori</th>
                                        <th>Fiyat</th>
                                        <th>Stok Durumu</th>
                                        <th>İşlem</th>
                                    </tr>
                                </thead>
                                <tbody id="productsTableBody">
                                    <!-- Products will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>


                </div>
            </div>
        </div>
    </div>
</div>



@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
    $(document).ready(function() {
        let isProcessing = false;

        // Sayfa yüklendiğinde mevcut progress'i kontrol et
        checkInitialProgress();

    // Sync Products Button
    $('#syncBtn').click(async function() {
        if (isProcessing) return;

        // SweetAlert2 confirm dialog
        const syncConfirm = await Swal.fire({
            title: 'Ürün Senkronizasyonu',
            text: 'Shopier API\'den ürünleri senkronize etmek istediğinizden emin misiniz? Bu işlem biraz zaman alabilir.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Evet, Senkronize Et',
            cancelButtonText: 'İptal',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d'
        });

        if (!syncConfirm.isConfirmed) {
            return;
        }

        isProcessing = true;
        $(this).prop('disabled', true);

        showLoadingModal('Ürünler Senkronize Ediliyor', 'Barcodes tablosu yedekleniyor ve Shopier API\'den ürünler çekiliyor...');

        $.ajax({
            url: '{{ route("optimization.products.sync-shopier") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                hideLoadingModal();

                if (response.success) {
                    displaySyncResults(response.data);
                    showSuccessToast(response.message);
                } else {
                    showErrorToast(response.message);
                }
            },
            error: function(xhr) {
                hideLoadingModal();
                let message = 'Senkronizasyon sırasında hata oluştu';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showErrorToast(message);
            },
            complete: function() {
                isProcessing = false;
                $('#syncBtn').prop('disabled', false);
            }
        });
    });

    // Cleanup Products Button
    $('#cleanupBtn').click(async function() {

        if (isProcessing) return;

        // SweetAlert2 confirm dialog
        const cleanupConfirm = await Swal.fire({
            title: 'Ürün Temizleme',
            text: 'API\'den bulunamayan ürünleri temizlemek istediğinizden emin misiniz? Bu işlem geri alınamaz!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Evet, Temizle',
            cancelButtonText: 'İptal',
            confirmButtonColor: '#ffc107',
            cancelButtonColor: '#6c757d'
        });

        if (!cleanupConfirm.isConfirmed) {
            return;
        }

        isProcessing = true;
        $(this).prop('disabled', true);

        showLoadingModal('Ürünler Temizleniyor', 'Queue\'ya job eklendi. İşlem arka planda devam ediyor...');

        $.ajax({
            url: '{{ route("optimization.products.cleanup-not-found") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                hideLoadingModal();

                if (response.success) {
                    showSuccessToast(response.message);
                    startProgressTracking(); // Progress tracking başlat
                } else {
                    showErrorToast(response.message);
                }
            },
            error: function(xhr) {
                hideLoadingModal();
                let message = 'Temizleme sırasında hata oluştu';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showErrorToast(message);
            },
            complete: function() {
                isProcessing = false;
                $('#cleanupBtn').prop('disabled', false);
            }
        });
    });

    // Check Results Button
    $('#checkResultsBtn').click(function() {
        if (isProcessing) return;

        isProcessing = true;
        $(this).prop('disabled', true);

        showLoadingModal('Sonuçlar Kontrol Ediliyor', 'Temizleme işleminin sonuçları kontrol ediliyor...');

        $.ajax({
            url: '{{ route("optimization.products.check-cleanup-results") }}',
            method: 'GET',
            success: function(response) {
                hideLoadingModal();

                if (response.success) {
                    displayCleanupResults(response.data);
                    showSuccessToast(response.message);
                } else {
                    showWarningToast(response.message);
                }
            },
            error: function(xhr) {
                hideLoadingModal();
                let message = 'Sonuç kontrolü sırasında hata oluştu';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                showErrorToast(message);
            },
            complete: function() {
                isProcessing = false;
                $('#checkResultsBtn').prop('disabled', false);
            }
        });
    });

    // Progress tracking
    let progressInterval;

    function startProgressTracking() {
        $('#progressSection').show();
        progressInterval = setInterval(checkProgress, 1000); // Her 1 saniyede bir kontrol et
    }

    function stopProgressTracking() {
        if (progressInterval) {
            clearInterval(progressInterval);
        }
    }

    function checkProgress() {
        $.ajax({
            url: '{{ route("optimization.products.check-cleanup-progress") }}',
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    updateProgress(response.data);

                    if (response.data.status === 'completed') {
                        stopProgressTracking();
                        showSuccessToast('İşlem tamamlandı!');
                    }
                }
            },
            error: function(xhr) {
                console.log('Progress kontrol hatası');
            }
        });
    }

    function checkInitialProgress() {
        $.ajax({
            url: '{{ route("optimization.products.check-cleanup-progress") }}',
            method: 'GET',
            success: function(response) {
                if (response.success && response.data.status === 'running') {
                    // İşlem hala devam ediyor, progress tracking başlat
                    $('#progressSection').show();
                    updateProgress(response.data);
                    startProgressTracking();
                } else if (response.success && response.data.status === 'completed') {
                    // İşlem tamamlanmış, sonuçları göster
                    $('#progressSection').show();
                    updateProgress(response.data);
                    showSuccessToast('İşlem tamamlandı!');
                }
            },
            error: function(xhr) {
                // Progress yok, normal durum
            }
        });
    }

    function updateProgress(data) {
        $('#progressBar').css('width', data.progress + '%');
        $('#progressPercent').text(data.progress + '%');
        $('#progressText').text(data.message);

        if (data.total_products) {
            $('#progressDetails').text(`${data.current_product || 0} / ${data.total_products} ürün işlendi`);
        }

        // Zaman bilgisi
        if (data.started_at) {
            const startTime = new Date(data.started_at);
            const now = new Date();
            const elapsed = Math.floor((now - startTime) / 1000);
            $('#progressTime').text(`Geçen süre: ${elapsed} saniye`);
        }

        // Progress bar rengini duruma göre ayarla
        let progressClass = 'bg-primary';
        if (data.status === 'completed') {
            progressClass = 'bg-success';
            $('#progressSection .fa-spin').removeClass('fa-spin');
        } else if (data.status === 'error') {
            progressClass = 'bg-danger';
        }

        $('#progressBar').removeClass('bg-primary bg-success bg-danger').addClass(progressClass);
    }

        // SweetAlert2 Loading Modal
        let loadingSwal = null;

        function showLoadingModal(title, message) {
            loadingSwal = Swal.fire({
                title: title,
                text: message,
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        function hideLoadingModal() {
            if (loadingSwal) {
                Swal.close();
                loadingSwal = null;
            }
        }

        // SweetAlert2 Toast Functions
        function showSuccessToast(message) {
            Swal.fire({
                title: 'Başarılı!',
                text: message,
                icon: 'success',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }

        function showErrorToast(message) {
            Swal.fire({
                title: 'Hata!',
                text: message,
                icon: 'error',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 5000,
                timerProgressBar: true
            });
        }

        function showWarningToast(message) {
            Swal.fire({
                title: 'Uyarı!',
                text: message,
                icon: 'warning',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true
            });
        }


    function displaySyncResults(data) {
        $('#totalScanned').text(data.total_scanned);
        $('#totalSynced').text(data.total_synced);
        $('#totalSkipped').text(data.total_skipped);
        $('#failedCount').text(0);

        let tableBody = $('#productsTableBody');
        tableBody.empty();

        data.synced_products.forEach(function(product) {
            let row = `
                <tr>
                    <td>${product.id}</td>
                    <td>${product.title}</td>
                    <td><span class="badge bg-info">${product.type}</span></td>
                    <td>-</td>
                    <td>-</td>
                    <td><span class="badge bg-success">${product.status}</span></td>
                    <td><span class="badge bg-success">Başarılı</span></td>
                </tr>
            `;
            tableBody.append(row);
        });

        // Yedek bilgilerini göster
        if (data.backup_info) {
            let backupInfo = data.backup_info;
            Swal.fire({
                title: 'Yedek Bilgileri',
                html: `
                    <div class="text-start">
                        <p><strong>Barcodes tablosu yedeklendi.</strong></p>
                        <p><strong>Dosya:</strong> ${backupInfo.filename}</p>
                        <p><strong>Boyut:</strong> ${(backupInfo.size / 1024).toFixed(2)} KB</p>
                        <p><strong>Kayıt Sayısı:</strong> ${backupInfo.record_count || 'N/A'}</p>
                        <p><strong>Tarih:</strong> ${backupInfo.timestamp}</p>
                    </div>
                `,
                icon: 'info',
                confirmButtonText: 'Tamam',
                confirmButtonColor: '#17a2b8'
            });
        }

        $('#resultsSection').show();
    }

    function displayCleanupResults(data) {
        $('#totalScanned').text(data.total_checked);
        $('#totalSynced').text(data.total_removed);
        $('#totalSkipped').text(data.removed_products.length);
        $('#failedCount').text(data.total_errors);

        let tableBody = $('#productsTableBody');
        tableBody.empty();

        // Silinen ana ürünler
        data.removed_products.forEach(function(product) {
            let row = `
                <tr>
                    <td>${product.product_id}</td>
                    <td>${product.product_name}</td>
                    <td><span class="badge bg-danger">Ana Ürün</span></td>
                    <td>-</td>
                    <td>-</td>
                    <td><span class="badge bg-danger">Silindi</span></td>
                    <td><span class="badge bg-danger">API'de Bulunamadı</span></td>
                </tr>
            `;
            tableBody.append(row);
        });

        // Silinen varyantlar
        data.removed_variants.forEach(function(variant) {
            let row = `
                <tr>
                    <td>${variant.product_id}</td>
                    <td>${variant.product_name}</td>
                    <td><span class="badge bg-warning">Varyant</span></td>
                    <td>${variant.variation_id}</td>
                    <td>-</td>
                    <td><span class="badge bg-danger">Silindi</span></td>
                    <td><span class="badge bg-danger">API'de Bulunamadı</span></td>
                </tr>
            `;
            tableBody.append(row);
        });

        $('#resultsSection').show();
    }


});
</script>
@endpush
