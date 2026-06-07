@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <h1 class="mb-4">Kargo Kaydı Düzenle</h1>
    <form action="{{ route('shippings.update', $shipping->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="row mb-3">
            <div class="col-md-6">
                <label for="order_id" class="form-label">Sipariş ID</label>
                <input type="text" name="order_id" id="order_id" class="form-control" required value="{{ old('order_id', $shipping->order_id) }}">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Durum</label>
                <select name="status" id="status" class="form-select" required>
                    <option value="shipped" @selected(old('status', $shipping->status)=='shipped')>Kargolandı</option>
                    <option value="notShipped" @selected(old('status', $shipping->status)=='notShipped')>Kargolanmadı</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="method" class="form-label">Yöntem</label>
                <select name="method" id="method" class="form-select" required>
                    <option value="standard" @selected(old('method', $shipping->method)=='standard')>Standart</option>
                    <option value="contracted" @selected(old('method', $shipping->method)=='contracted')>Anlaşmalı</option>
                </select>
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="type" class="form-label">Tür</label>
                <select name="type" id="type" class="form-select" required>
                    <option value="firstShipment" @selected(old('type', $shipping->type)=='firstShipment')>İlk Gönderim</option>
                    <option value="secondShipment" @selected(old('type', $shipping->type)=='secondShipment')>İkinci Gönderim</option>
                    <option value="returnShipment" @selected(old('type', $shipping->type)=='returnShipment')>İade</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="company_id" class="form-label">Kargo Firması</label>
                <select name="company" id="company_id" class="form-select">
                    <option value="">Seçiniz</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->name }}" @selected(old('company', $shipping->company) == $company->name)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="code" class="form-label">Kargo Kodu</label>
                <input type="text" name="code" id="code" class="form-control" value="{{ old('code', $shipping->code) }}">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="tracking_number" class="form-label">Takip No</label>
                <input type="text" name="tracking_number" id="tracking_number" class="form-control" value="{{ old('tracking_number', $shipping->tracking_number) }}">
            </div>
            <div class="col-md-4">
                <label for="tracking_url" class="form-label">Takip Linki</label>
                <input type="text" name="tracking_url" id="tracking_url" class="form-control" value="{{ old('tracking_url', $shipping->tracking_url) }}">
            </div>
            <div class="col-md-4">
                <label for="date_created" class="form-label">Oluşturulma Tarihi</label>
                <input type="datetime-local" name="date_created" id="date_created" class="form-control" value="{{ old('date_created', $shipping->date_created ? date('Y-m-d\TH:i', strtotime($shipping->date_created)) : '') }}">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-4">
                <label for="date_dispatched" class="form-label">Kargoya Veriliş Tarihi</label>
                <input type="datetime-local" name="date_dispatched" id="date_dispatched" class="form-control" value="{{ old('date_dispatched', $shipping->date_dispatched ? date('Y-m-d\TH:i', strtotime($shipping->date_dispatched)) : '') }}">
            </div>
            <div class="col-md-2">
                <label for="size" class="form-label">Boyut</label>
                <input type="text" name="size" id="size" class="form-control" value="{{ old('size', $shipping->size) }}">
            </div>
            <div class="col-md-2">
                <label for="size_unit" class="form-label">Boyut Birimi</label>
                <input type="text" name="size_unit" id="size_unit" class="form-control" value="{{ old('size_unit', $shipping->size_unit) }}">
            </div>
            <div class="col-md-2">
                <label for="weight" class="form-label">Ağırlık</label>
                <input type="text" name="weight" id="weight" class="form-control" value="{{ old('weight', $shipping->weight) }}">
            </div>
            <div class="col-md-2">
                <label for="weight_unit" class="form-label">Ağırlık Birimi</label>
                <input type="text" name="weight_unit" id="weight_unit" class="form-control" value="{{ old('weight_unit', $shipping->weight_unit) }}">
            </div>
        </div>
        <div class="row mb-3">
            <div class="col-md-2">
                <label for="cost" class="form-label">Kargo Ücreti</label>
                <input type="text" name="cost" id="cost" class="form-control" value="{{ old('cost', $shipping->cost) }}">
            </div>
            <div class="col-md-2">
                <label for="currency" class="form-label">Para Birimi</label>
                <input type="text" name="currency" id="currency" class="form-control" value="{{ old('currency', $shipping->currency) }}">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Güncelle</button>
        <a href="{{ route('shippings.index') }}" class="btn btn-secondary">İptal</a>
    </form>
</div>
@endsection 