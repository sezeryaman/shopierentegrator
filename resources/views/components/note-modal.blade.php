@props(['order'])

@if($order->note)
<div class="modal fade" id="noteModal" tabindex="-1" aria-labelledby="noteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="noteModalLabel">
                    <i class="fas fa-sticky-note me-2"></i>
                    Sipariş Notu
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Sipariş #{{ $order->id }}</strong> için not:
                </div>
                <div class="card">
                    <div class="card-body">
                        <p class="mb-0">{{ $order->note }}</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Sayfa yüklendiğinde modalı otomatik göster
    var noteModal = new bootstrap.Modal(document.getElementById('noteModal'));
    noteModal.show();
});
</script>
@endif 