@extends('layouts.app')

@section('title', 'Ürün Barkodlama - Optimizasyon')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-barcode me-2"></i>
                        Ürün Barkodlama
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Barkod Atama Kuralları</h6>
                                <ul class="mb-0">
                                    <li>Ana ürünlere (varyantı olmayan) barkod atanır</li>
                                    <li>Varyantı olan ürünlerde sadece varyantlara barkod atanır</li>
                                    <li>Zaten barkod atanmış ürünler atlanır</li>
                                    <li>Barkodlar EAN-13 formatında benzersiz olarak oluşturulur</li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-grid gap-2">
                                <button id="scanBtn" class="btn btn-success btn-lg">
                                    <i class="fas fa-search me-2"></i>
                                    Barkod Atanacak Ürünleri Tara
                                </button>
                                <button id="assignBtn" class="btn btn-primary btn-lg" disabled>
                                    <i class="fas fa-barcode me-2"></i>
                                    Barkodları Toplu Ata
                                </button>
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
                                        <small class="text-muted">Taranan Ürün</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-warning">
                                    <div class="card-body text-center text-white">
                                        <h5 id="totalFound">0</h5>
                                        <small>Barkod Atanacak</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-success">
                                    <div class="card-body text-center text-white">
                                        <h5 id="assignedCount">0</h5>
                                        <small>Atanan Barkod</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-danger">
                                    <div class="card-body text-center text-white">
                                        <h5 id="failedCount">0</h5>
                                        <small>Başarısız</small>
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
                                        <th>Varyant</th>
                                        <th>Fiyat</th>
                                        <th>Durum</th>
                                        <th>İşlem</th>
                                    </tr>
                                </thead>
                                <tbody id="productsTableBody">
                                    <!-- Products will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Status Messages -->
                    <div id="statusMessages" class="mt-3">
                        <!-- Status messages will appear here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Modal -->
<div class="modal fade" id="loadingModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Yükleniyor...</span>
                </div>
                <h5 id="loadingTitle">İşlem Devam Ediyor</h5>
                <p id="loadingMessage" class="text-muted">Lütfen bekleyin...</p>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let isProcessing = false;
    let currentBatch = 0;
    let totalBatches = 0;

    // Scan Products Button
    $('#scanBtn').click(function() {
        if (isProcessing) return;
        
        isProcessing = true;
        $(this).prop('disabled', true);
        
        showLoadingModal('Ürünler Taranıyor', 'Shopier API\'den ürünler çekiliyor...');
        
        $.ajax({
            url: '{{ route("optimization.products.scan-barcode") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                hideLoadingModal();
                
                if (response.success) {
                    displayScanResults(response.data);
                    $('#assignBtn').prop('disabled', false);
                    addStatusMessage('success', response.message);
                } else {
                    addStatusMessage('danger', response.message);
                }
            },
            error: function(xhr) {
                hideLoadingModal();
                let message = 'Tarama sırasında hata oluştu';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                addStatusMessage('danger', message);
            },
            complete: function() {
                isProcessing = false;
                $('#scanBtn').prop('disabled', false);
            }
        });
    });

    // Assign Barcodes Button
    $('#assignBtn').click(function() {
        if (isProcessing) return;
        
        if (!confirm('Barkod atama işlemi başlatılsın mı? Bu işlem toplu olarak yapılacaktır.')) {
            return;
        }
        
        isProcessing = true;
        $(this).prop('disabled', true);
        
        startBarcodeAssignment();
    });

    function displayScanResults(data) {
        $('#totalScanned').text(data.total_scanned);
        $('#totalFound').text(data.total_found);
        $('#assignedCount').text('0');
        $('#failedCount').text('0');
        
        // Display products in table
        let tableBody = '';
        data.products.forEach(function(product) {
            tableBody += `
                <tr>
                    <td><code>${product.id}</code></td>
                    <td>${product.title}</td>
                    <td>
                        <span class="badge ${product.type === 'product' ? 'bg-primary' : 'bg-info'}">
                            ${product.type === 'product' ? 'Ana Ürün' : 'Varyant'}
                        </span>
                    </td>
                    <td>${product.variation_id || '-'}</td>
                    <td>${product.price}</td>
                    <td>
                        <span class="badge ${product.status === 'active' ? 'bg-success' : 'bg-secondary'}">
                            ${product.status}
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-warning">Bekliyor</span>
                    </td>
                </tr>
            `;
        });
        
        $('#productsTableBody').html(tableBody);
        $('#resultsSection').show();
    }

    function startBarcodeAssignment() {
        showProgressSection();
        // İşlem başında popup'ı aç
        showLoadingModal('Barkodlar Atanıyor', 'İşlem başlatılıyor...');
        processNextBatch();
    }

    function processNextBatch() {
        $.ajax({
            url: '{{ route("optimization.products.assign-barcodes") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    updateProgress(response.data);
                    
                    if (response.data.is_completed) {
                        // İşlem tamamlandı - popup'ı kapat
                        hideLoadingModal();
                        addStatusMessage('success', 'Tüm barkodlar başarıyla atandı!');
                        $('#assignBtn').prop('disabled', true);
                        isProcessing = false;
                    } else {
                        // Devam et - popup açık kalacak
                        setTimeout(processNextBatch, 500); // 500ms bekle
                    }
                } else {
                    // Hata durumunda popup'ı kapat
                    hideLoadingModal();
                    addStatusMessage('danger', response.message);
                    isProcessing = false;
                    $('#assignBtn').prop('disabled', false);
                }
            },
            error: function(xhr) {
                // Hata durumunda popup'ı kapat
                hideLoadingModal();
                let message = 'Barkod atama sırasında hata oluştu';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                addStatusMessage('danger', message);
                isProcessing = false;
                $('#assignBtn').prop('disabled', false);
            }
        });
    }

    function updateProgress(data) {
        let currentAssigned = parseInt($('#assignedCount').text()) + data.assigned_count;
        let currentFailed = parseInt($('#failedCount').text()) + data.failed_count;
        
        $('#assignedCount').text(currentAssigned);
        $('#failedCount').text(currentFailed);
        
        // Progress bar güncelle
        let totalProcessed = currentAssigned + currentFailed;
        let totalFound = parseInt($('#totalFound').text());
        let progress = Math.round((totalProcessed / totalFound) * 100);
        
        $('#progressBar').css('width', progress + '%');
        $('#progressPercent').text(progress + '%');
        $('#progressText').text(`${totalProcessed} / ${totalFound} ürün işlendi (${data.assigned_count} yeni atanan)`);
        
        // Loading modal mesajını güncelle
        $('#loadingMessage').text(`${totalProcessed} / ${totalFound} ürün işlendi. ${data.remaining_count} ürün kaldı.`);
        
        addStatusMessage('info', data.message);
    }

    function showProgressSection() {
        $('#progressSection').show();
        $('#progressBar').css('width', '0%');
        $('#progressPercent').text('0%');
        $('#progressText').text('Hazırlanıyor...');
    }

    function showLoadingModal(title, message) {
        $('#loadingTitle').text(title);
        $('#loadingMessage').text(message);
        $('#loadingModal').modal('show');
    }

    function hideLoadingModal() {
        $('#loadingModal').modal('hide');
    }

    function addStatusMessage(type, message) {
        let alertClass = 'alert-' + type;
        let iconClass = type === 'success' ? 'fa-check-circle' : 
                       type === 'danger' ? 'fa-exclamation-circle' : 
                       type === 'warning' ? 'fa-exclamation-triangle' : 'fa-info-circle';
        
        let html = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                <i class="fas ${iconClass} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        $('#statusMessages').prepend(html);
        
        // Auto remove after 10 seconds
        setTimeout(function() {
            $('#statusMessages .alert').first().fadeOut();
        }, 10000);
    }
});
</script>
@endpush 