@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <h1 class="mb-4">Kargo Kaydı Ekle</h1>
    
    <!-- Shopier siparişi uyarısı -->
    <div id="shopier-warning" class="alert alert-info d-none">
        <i class="fas fa-info-circle"></i>
        <strong>Shopier Siparişi:</strong> Bu sipariş Shopier'den geldiği için kargo bilgileri hem veritabanına hem de Shopier API'sine kaydedilecektir.
    </div>
    
    <form action="{{ route('shippings.store') }}" method="POST">
        @csrf
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="order_id" class="form-label">Sipariş ID</label>
                <input type="text" name="order_id" id="order_id" class="form-control" required value="{{ old('order_id', $order_id ?? '') }}" @if(!empty($order_id)) readonly @endif>
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Durum</label>
                <select name="status" id="status" class="form-select" required>
                    <option value="shipped" @selected(old('status')=='shipped')>Kargolandı</option>
                    <option value="notShipped" @selected(old('status')=='notShipped')>Kargolanmadı</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="method" class="form-label">Yöntem</label>
                <select name="method" id="method" class="form-select" required>
                    <option value="standard" @selected(old('method')=='standard')>Standart</option>
                    <option value="contracted" @selected(old('method')=='contracted')>Anlaşmalı</option>
                </select>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="type" class="form-label">Tür</label>
                <select name="type" id="type" class="form-select" required>
                    <option value="firstShipment" @selected(old('type')=='firstShipment')>İlk Gönderim</option>
                    <option value="secondShipment" @selected(old('type')=='secondShipment')>İkinci Gönderim</option>
                    <option value="returnShipment" @selected(old('type')=='returnShipment')>İade</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="company_id" class="form-label">Kargo Firması</label>
                <select name="company" id="company_id" class="form-select">
                    <option value="">Seçiniz</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->name }}" @selected(old('company') == $company->name)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="code" class="form-label">Kargo Kodu</label>
                <input type="text" name="code" id="code" class="form-control" value="{{ old('code') }}">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="tracking_number" class="form-label">Takip No</label>
                <input type="text" name="tracking_number" id="tracking_number" class="form-control" value="{{ old('tracking_number') }}">
            </div>
            <div class="col-md-6">
                <label for="tracking_url" class="form-label">Takip Linki</label>
                <input type="text" name="tracking_url" id="tracking_url" class="form-control" value="{{ old('tracking_url') }}">
            </div>
            <div class="col-md-6">
                <label for="tracking_number" class="form-label">Takip No</label>
                <input type="text" name="tracking_number" id="tracking_number" class="form-control" value="{{ old('tracking_number') }}">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="date_dispatched" class="form-label">Kargoya Veriliş Tarihi</label>
                <input type="datetime-local" name="date_dispatched" id="date_dispatched" class="form-control" value="{{ old('date_dispatched') }}">
            </div>
            <div class="col-md-2">
                <label for="size" class="form-label">Boyut</label>
                <input type="text" name="size" id="size" class="form-control" value="{{ old('size') }}">
            </div>
            <div class="col-md-2">
                <label for="size_unit" class="form-label">Boyut Birimi</label>
                <input type="text" name="size_unit" id="size_unit" class="form-control" value="{{ old('size_unit') }}">
            </div>
            <div class="col-md-2">
                <label for="weight" class="form-label">Ağırlık</label>
                <input type="text" name="weight" id="weight" class="form-control" value="{{ old('weight') }}">
            </div>
            <div class="col-md-2">
                <label for="weight_unit" class="form-label">Ağırlık Birimi</label>
                <input type="text" name="weight_unit" id="weight_unit" class="form-control" value="{{ old('weight_unit') }}">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="cost" class="form-label">Kargo Ücreti</label>
                <input type="text" name="cost" id="cost" class="form-control" value="{{ old('cost') }}">
                <input type="hidden" name="currency" value="TRY">
            </div>
            <div class="col-md-4">
                <label for="date_created" class="form-label">Oluşturulma Tarihi</label>
                <input type="datetime-local" name="date_created" id="date_created" class="form-control" value="{{ old('date_created', now()->format('Y-m-d\TH:i')) }}">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Kaydet</button>
        <a href="{{ route('shippings.index') }}" class="btn btn-secondary">İptal</a>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const orderIdInput = document.getElementById('order_id');
    const shopierWarning = document.getElementById('shopier-warning');
    
    function checkOrderType() {
        const orderId = orderIdInput.value.trim();
        if (orderId.startsWith('SH-')) {
            shopierWarning.classList.remove('d-none');
        } else {
            shopierWarning.classList.add('d-none');
        }
    }
    
    // Sayfa yüklendiğinde kontrol et
    checkOrderType();
    
    // Input değiştiğinde kontrol et
    orderIdInput.addEventListener('input', checkOrderType);
});
</script>
@endsection 