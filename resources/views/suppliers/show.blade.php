@extends('layouts.app')

@section('title', 'Tedarikçi Detayı - Shopier')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-truck"></i> Tedarikçi Detayı
                    </h5>
                    <div class="btn-group" role="group">
                        <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> Düzenle
                        </a>
                        <form action="{{ route('suppliers.destroy', $supplier) }}" 
                              method="POST" 
                              class="d-inline"
                              onsubmit="return confirm('Bu tedarikçiyi silmek istediğinizden emin misiniz?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="bi bi-trash"></i> Sil
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Temel Bilgiler</h6>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Tedarikçi Adı</label>
                            <p class="form-control-plaintext">{{ $supplier->name }}</p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">İletişim Kişisi</label>
                            <p class="form-control-plaintext">{{ $supplier->contact_person ?: 'Belirtilmemiş' }}</p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Vergi Numarası</label>
                            <p class="form-control-plaintext">{{ $supplier->tax_number ?: 'Belirtilmemiş' }}</p>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">İletişim Bilgileri</h6>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">E-posta</label>
                            <p class="form-control-plaintext">
                                @if($supplier->email)
                                    <a href="mailto:{{ $supplier->email }}">{{ $supplier->email }}</a>
                                @else
                                    Belirtilmemiş
                                @endif
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Telefon</label>
                            <p class="form-control-plaintext">
                                @if($supplier->phone)
                                    <a href="tel:{{ $supplier->phone }}">{{ $supplier->phone }}</a>
                                @else
                                    Belirtilmemiş
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                @if($supplier->address)
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-muted mb-3">Adres</h6>
                        <div class="mb-3">
                            <p class="form-control-plaintext">{{ $supplier->address }}</p>
                        </div>
                    </div>
                </div>
                @endif

                @if($supplier->notes)
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-muted mb-3">Notlar</h6>
                        <div class="mb-3">
                            <p class="form-control-plaintext">{{ $supplier->notes }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <div class="row">
                    <div class="col-12">
                        <h6 class="text-muted mb-3">Sistem Bilgileri</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Kayıt Tarihi</label>
                                    <p class="form-control-plaintext">{{ $supplier->created_at ? $supplier->created_at->format('d.m.Y H:i') : '-' }}</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Son Güncelleme</label>
                                    <p class="form-control-plaintext">{{ $supplier->updated_at ? $supplier->updated_at->format('d.m.Y H:i') : '-' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('suppliers.index') }}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Tedarikçi Listesine Dön
                    </a>
                    <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Düzenle
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 