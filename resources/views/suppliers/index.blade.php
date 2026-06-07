@extends('layouts.app')

@section('title', 'Tedarikçiler - Shopier')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="bi bi-truck"></i> Tedarikçiler
                    </h5>
                    <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Yeni Tedarikçi Ekle
                    </a>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($suppliers->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tedarikçi Adı</th>
                                        <th>İletişim Kişisi</th>
                                        <th>E-posta</th>
                                        <th>Telefon</th>
                                        <th>Vergi No</th>
                                        <th>İşlemler</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($suppliers as $supplier)
                                        <tr>
                                            <td>{{ $supplier->id }}</td>
                                            <td>
                                                <strong>{{ $supplier->name }}</strong>
                                                @if($supplier->notes)
                                                    <br><small class="text-muted">{{ Str::limit($supplier->notes, 50) }}</small>
                                                @endif
                                            </td>
                                            <td>{{ $supplier->contact_person ?: '-' }}</td>
                                            <td>
                                                @if($supplier->email)
                                                    <a href="mailto:{{ $supplier->email }}">{{ $supplier->email }}</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                @if($supplier->phone)
                                                    <a href="tel:{{ $supplier->phone }}">{{ $supplier->phone }}</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $supplier->tax_number ?: '-' }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('suppliers.show', $supplier) }}" 
                                                       class="btn btn-sm btn-outline-info" 
                                                       title="Görüntüle">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="{{ route('suppliers.edit', $supplier) }}" 
                                                       class="btn btn-sm btn-outline-warning" 
                                                       title="Düzenle">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('suppliers.destroy', $supplier) }}" 
                                                          method="POST" 
                                                          class="d-inline"
                                                          onsubmit="return confirm('Bu tedarikçiyi silmek istediğinizden emin misiniz?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" 
                                                                class="btn btn-sm btn-outline-danger" 
                                                                title="Sil">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="bi bi-truck display-1 text-muted"></i>
                            <h4 class="mt-3 text-muted">Henüz tedarikçi bulunmuyor</h4>
                            <p class="text-muted">İlk tedarikçinizi eklemek için aşağıdaki butona tıklayın.</p>
                            <a href="{{ route('suppliers.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> İlk Tedarikçiyi Ekle
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 