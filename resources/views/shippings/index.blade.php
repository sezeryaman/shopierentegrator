@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Kargo Yönetimi</h1>
    
    <!-- Başarı mesajları -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    
    <!-- Uyarı mesajları -->
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    
    <!-- Bilgi mesajları -->
    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-info-circle"></i>
            {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    
    <div class="mb-3">
        <a href="{{ route('shippings.create') }}" class="btn btn-success">+ Kargo Kaydı Ekle</a>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kargo Kodu</th>
                    <th>Sipariş ID</th>
                    <th>Durum</th>
                    <th>Kargo Firması</th>
                    <th>Takip No</th>
                    <th>Oluşturulma</th>
                    <th>Kaynak</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allShippings as $shipping)
                    <tr>
                        <td>{{ $shipping['code'] ?? '-' }}</td>
                        <td>{{ $shipping['order_id'] ?? '-' }}</td>
                        <td>{{ $shipping['status'] ?? '-' }}</td>
                        <td>{{ $shipping['company'] ?? '-' }}</td>
                        <td>{{ $shipping['tracking_number'] ?? '-' }}</td>
                        <td>{{ $shipping['date_created'] ?? $shipping['created_at'] ?? '-' }}</td>
                        <td>
                            @if($shipping['source'] === 'shopier')
                                <span class="badge bg-primary">Shopier</span>
                            @else
                                <span class="badge bg-success">İnternet</span>
                            @endif
                        </td>
                        <td>
                            @if($shipping['source'] === 'internet')
                                <a href="{{ route('shippings.show', $shipping['id']) }}" class="btn btn-sm btn-info">Görüntüle</a>
                                <a href="{{ route('shippings.edit', $shipping['id']) }}" class="btn btn-sm btn-warning">Düzenle</a>
                                <form action="{{ route('shippings.destroy', $shipping['id']) }}" method="POST" style="display:inline-block;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Silmek istediğinize emin misiniz?')">Sil</button>
                                </form>
                            @else
                                <span class="text-muted">API Kargo</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Kargo kaydı bulunamadı.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection 