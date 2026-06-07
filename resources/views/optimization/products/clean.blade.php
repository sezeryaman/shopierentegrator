@extends('layouts.app')

@section('title', 'Ürün Temizleme')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="alert alert-info d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-info-circle me-2"></i>
                <div>
                    <strong>Ürün Temizleme:</strong> Bu işlem Shopier'da başlığı <code>1_</code> ile başlayan ürünleri bulur ve siler. <br>
                    <ul class="mb-0 mt-1">
                        <li>1. Aşama: Tüm ürünler taranır ve silinecek olanlar listelenir.</li>
                        <li>2. Aşama: Onayınızla ürünler topluca silinir.</li>
                    </ul>
                </div>
            </div>

            <div class="mb-3">
                <button id="scanBtn" class="btn btn-primary me-2">
                    <i class="bi bi-search"></i> Ürünleri Tara
                </button>
                <button id="deleteBtn" class="btn btn-danger" disabled>
                    <i class="bi bi-trash"></i> Ürünleri Sil
                </button>
            </div>

            <div id="progressContainer" class="mb-3 d-none">
                <div class="progress">
                    <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                </div>
                <small id="progressText" class="text-muted">Hazırlanıyor...</small>
            </div>

            <div id="resultsContainer" class="d-none">
                <h5 class="mb-3">Silinecek Ürünler</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Başlık</th>
                                <th>Fiyat</th>
                                <th>Durum</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody">
                        </tbody>
                    </table>
                </div>
            </div>

            <div id="statsContainer" class="row d-none mt-4">
                <div class="col-md-4">
                    <div class="card text-bg-primary mb-3">
                        <div class="card-body text-center">
                            <div class="card-title">Toplam Taranan</div>
                            <div id="totalScanned" class="display-6">0</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-bg-warning mb-3">
                        <div class="card-body text-center">
                            <div class="card-title">Bulunan Ürün</div>
                            <div id="totalFound" class="display-6">0</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-bg-success mb-3">
                        <div class="card-body text-center">
                            <div class="card-title">Silinen Ürün</div>
                            <div id="totalDeleted" class="display-6">0</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Onay Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="confirmModalLabel"><i class="bi bi-exclamation-triangle me-2"></i>Dikkat!</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
      </div>
      <div class="modal-body">
        <p><span id="deleteCount">0</span> adet ürün silinecek. Bu işlem geri alınamaz. Devam etmek istediğinizden emin misiniz?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Evet, Sil</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const scanBtn = document.getElementById('scanBtn');
        const deleteBtn = document.getElementById('deleteBtn');
        const progressContainer = document.getElementById('progressContainer');
        const progressBar = document.getElementById('progressBar');
        const progressText = document.getElementById('progressText');
        const resultsContainer = document.getElementById('resultsContainer');
        const productsTableBody = document.getElementById('productsTableBody');
        const statsContainer = document.getElementById('statsContainer');
        const totalScanned = document.getElementById('totalScanned');
        const totalFound = document.getElementById('totalFound');
        const totalDeleted = document.getElementById('totalDeleted');
        const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        const deleteCount = document.getElementById('deleteCount');

        let productsToDelete = [];

        scanBtn.addEventListener('click', function() {
            scanBtn.disabled = true;
            scanBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Taranıyor...';
            progressContainer.classList.remove('d-none');
            resultsContainer.classList.add('d-none');
            statsContainer.classList.add('d-none');
            
            // Progress bar'ı başlat
            progressBar.style.width = '0%';
            progressText.textContent = 'Tarama başlatılıyor...';

            fetch('{{ route("optimization.products.scan") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    productsToDelete = data.data.products;
                    displayResults(data.data);
                    deleteBtn.disabled = false;
                    progressText.textContent = 'Tarama tamamlandı!';
                    progressBar.style.width = '100%';
                } else {
                    alert('Hata: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu: ' + error.message);
            })
            .finally(() => {
                scanBtn.disabled = false;
                scanBtn.innerHTML = '<i class="bi bi-search"></i> Ürünleri Tara';
                setTimeout(() => {
                    progressContainer.classList.add('d-none');
                }, 2000);
            });
        });

        function displayResults(data) {
            productsTableBody.innerHTML = '';
            data.products.forEach(product => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${product.id}</td>
                    <td>${product.title}</td>
                    <td>${product.price}</td>
                    <td>${product.status}</td>
                `;
                productsTableBody.appendChild(row);
            });
            totalScanned.textContent = data.total_scanned;
            totalFound.textContent = data.total_found;
            totalDeleted.textContent = '0';
            resultsContainer.classList.remove('d-none');
            statsContainer.classList.remove('d-none');
        }

        deleteBtn.addEventListener('click', function() {
            if (productsToDelete.length === 0) {
                alert('Silinecek ürün bulunamadı. Lütfen önce tarama yapın.');
                return;
            }
            deleteCount.textContent = productsToDelete.length;
            confirmModal.show();
        });

        confirmDeleteBtn.addEventListener('click', function() {
            confirmModal.hide();
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Siliniyor...';
            
            // Batch silme işlemini başlat
            deleteProductsBatch();
        });
        
        // Batch silme fonksiyonu
        function deleteProductsBatch() {
            fetch('{{ route("optimization.products.delete-batch") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json',
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Silinen ürün sayısını güncelle
                    const currentDeleted = parseInt(totalDeleted.textContent) || 0;
                    totalDeleted.textContent = currentDeleted + data.data.deleted_count;
                    
                    if (data.data.is_completed) {
                        // Tüm ürünler silindi
                        alert('Tüm ürünler başarıyla silindi!');
                        productsToDelete = [];
                        deleteBtn.disabled = true;
                        deleteBtn.innerHTML = '<i class="bi bi-trash"></i> Ürünleri Sil';
                    } else {
                        // Hâlâ silinecek ürün var, devam et
                        setTimeout(() => {
                            deleteProductsBatch();
                        }, 1000); // 1 saniye bekle ve devam et
                    }
                } else {
                    alert('Hata: ' + data.message);
                    deleteBtn.disabled = false;
                    deleteBtn.innerHTML = '<i class="bi bi-trash"></i> Ürünleri Sil';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu: ' + error.message);
                deleteBtn.disabled = false;
                deleteBtn.innerHTML = '<i class="bi bi-trash"></i> Ürünleri Sil';
            });
        }
    });
</script>
@endpush 