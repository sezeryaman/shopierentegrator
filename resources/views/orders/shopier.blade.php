@extends('layouts.app')

@section('content')
<div class="container mt-4">
    <h2>Shopier Siparişleri</h2>
    <a href="{{ route('orders.index') }}" class="btn btn-secondary mb-3">Mağaza/İnternet Siparişleri</a>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Tarih</th>
                    <th>Müşteri</th>
                    <th>Telefon</th>
                    <th>Toplam</th>
                    <th>Durum</th>
                    <th>Ödeme</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order['id'] ?? '-' }}</td>
                        <td>{{ isset($order['dateCreated']) ? \Carbon\Carbon::parse($order['dateCreated'])->format('d.m.Y H:i') : '-' }}</td>
                        <td>{{ $order['shippingInfo']['firstName'] ?? '' }} {{ $order['shippingInfo']['lastName'] ?? '' }}</td>
                        <td>{{ $order['shippingInfo']['phone'] ?? '-' }}</td>
                        <td>{{ number_format($order['totals']['total'] ?? 0, 2) }} {{ $order['currency'] ?? 'TRY' }}</td>
                        <td>
                            @if(($order['status'] ?? '') === 'fulfilled')
                                <span class="badge bg-success">Tamamlandı</span>
                            @else
                                <span class="badge bg-warning text-dark">Bekliyor</span>
                            @endif
                        </td>
                        <td>
                            @if(($order['paymentStatus'] ?? '') === 'paid')
                                <span class="badge bg-success">Ödendi</span>
                            @else
                                <span class="badge bg-danger">Ödenmedi</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('orders.show', 'SH-' . $order['id']) }}" class="btn btn-sm btn-outline-primary">Görüntüle</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Shopier siparişi bulunamadı.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection 