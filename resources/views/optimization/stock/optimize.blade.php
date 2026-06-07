@extends('layouts.app')

@section('title', 'Stok Optimizasyonu')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line text-primary"></i>
                        Stok Optimizasyonu
                    </h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> Stok Optimizasyonu</h5>
                        <p class="mb-0">
                            Bu işlem, barcodes tablosundaki barkodlu ürünleri Shopier API'sinden tarayarak 
                            stok bilgilerini alır ve supplier_movements tablosuna hareket kaydı oluşturur.
                        </p>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary btn-lg" id="startBtn">
                                <i class="fas fa-play"></i>
                                Stok Optimizasyonunu Başlat
                            </button>
                            
                            <button type="button" class="btn btn-danger btn-lg ml-2" id="stopBtn" style="display: none;">
                                <i class="fas fa-stop"></i>
                                İşlemi Durdur
                            </button>
                        </div>
                    </div>

                    <!-- Status -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="fas fa-info-circle"></i>
                                        İşlem Durumu
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div id="statusMessage" class="alert alert-info">
                                        İşlem henüz başlatılmadı.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    let statusInterval;
    
    $('#startBtn').click(function() {
        if (confirm('Stok optimizasyonunu başlatmak istediğinizden emin misiniz?')) {
            startOptimization();
        }
    });
    
    $('#stopBtn').click(function() {
        if (confirm('İşlemi durdurmak istediğinizden emin misiniz?')) {
            stopOptimization();
        }
    });
    
    function startOptimization() {
        $('#startBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Başlatılıyor...');
        $('#stopBtn').show();
        
        $.ajax({
            url: '{{ route("optimization.stock.scan") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showStatus('success', response.message);
                    startStatusCheck();
                } else {
                    showStatus('error', response.message);
                    resetButtons();
                }
            },
            error: function(xhr) {
                showStatus('error', 'İşlem başlatılamadı!');
                resetButtons();
            }
        });
    }
    
    function stopOptimization() {
        $('#stopBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Durduruluyor...');
        
        $.ajax({
            url: '{{ route("optimization.stock.stop-queue") }}',
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    clearInterval(statusInterval);
                    showStatus('success', response.message);
                    resetButtons();
                } else {
                    showStatus('error', response.message);
                }
            },
            error: function(xhr) {
                showStatus('error', 'İşlem durdurulamadı!');
            },
            complete: function() {
                $('#stopBtn').prop('disabled', false).html('<i class="fas fa-stop"></i> İşlemi Durdur');
            }
        });
    }
    
    function startStatusCheck() {
        statusInterval = setInterval(function() {
            checkStatus();
        }, 2000);
    }
    
    function checkStatus() {
        $.ajax({
            url: '{{ route("optimization.stock.status") }}',
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    updateStatus(response.data);
                }
            }
        });
    }
    
    function updateStatus(data) {
        let alertClass = 'alert-info';
        let icon = 'fas fa-info-circle';
        
        if (data.status === 'processing') {
            alertClass = 'alert-warning';
            icon = 'fas fa-spinner fa-spin';
        } else if (data.status === 'completed') {
            alertClass = 'alert-success';
            icon = 'fas fa-check-circle';
            clearInterval(statusInterval);
            resetButtons();
        } else if (data.status === 'error') {
            alertClass = 'alert-danger';
            icon = 'fas fa-exclamation-circle';
            clearInterval(statusInterval);
            resetButtons();
        }
        
        $('#statusMessage')
            .removeClass('alert-info alert-warning alert-success alert-danger')
            .addClass(alertClass)
            .html(`<i class="${icon}"></i> ${data.message}`);
    }
    
    function resetButtons() {
        $('#startBtn').prop('disabled', false).html('<i class="fas fa-play"></i> Stok Optimizasyonunu Başlat');
        $('#stopBtn').hide();
    }
    
    function showStatus(type, message) {
        let alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        let icon = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle';
        
        $('#statusMessage')
            .removeClass('alert-info alert-warning alert-success alert-danger')
            .addClass(alertClass)
            .html(`<i class="${icon}"></i> ${message}`);
    }
    
    // Sayfa yüklendiğinde durumu kontrol et
    checkStatus();
});
</script>
@endpush 