@extends('layouts.app')

@section('content')
    @php
        $lineItems = $order['lineItems'] ?? $order['items'] ?? $order['products'] ?? [];
    @endphp


@if(!$isShopier && $order->note)
    <x-note-modal :order="$order" />
@elseif($isShopier && $order && !empty($order['note']))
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
                        <strong>Shopier Sipariş #{{ $order['id'] ?? $orderId }}</strong> için not:
                    </div>
                    <div class="card">
                        <div class="card-body">
                            <p class="mb-0">{{ $order['note'] }}</p>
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
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>
            @if($isShopier)
                Shopier Sipariş Detayı #{{ $order['id'] ?? $orderId }}
            @else
                Sipariş Detayı #{{ $order->id }}
            @endif
        </h2>
        <div>
            @if(!$isShopier)
                <a href="{{ route('orders.edit', $order->id) }}" class="btn btn-warning">Düzenle</a>

                @if($existingRefund)
                    <button type="button" class="btn btn-danger" disabled title="Bu siparişe ait iade işlemi bulunduğu için silinemez">
                        <i class="fas fa-trash"></i> Sil (İade Var)
                    </button>
                @elseif($existingShipping)
                    <button type="button" class="btn btn-danger" disabled title="Bu siparişe ait kargo işlemi bulunduğu için silinemez">
                        <i class="fas fa-trash"></i> Sil (Kargo Var)
                    </button>
                @else
                    <form action="{{ route('orders.destroy', $order->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Siparişi silmek istediğinizden emin misiniz?')">
                            <i class="fas fa-trash"></i> Sil
                        </button>
                    </form>
                @endif
            @else
                <!-- Shopier siparişleri için iade kontrolü -->
                @if($existingRefund)
                    <button type="button" class="btn btn-danger" disabled title="Bu siparişe ait iade işlemi bulunduğu için silinemez">
                        <i class="fas fa-trash"></i> Sil (İade Var)
                    </button>
                @elseif($existingShipping)
                    <button type="button" class="btn btn-danger" disabled title="Bu siparişe ait kargo işlemi bulunduğu için silinemez">
                        <i class="fas fa-trash"></i> Sil (Kargo Var)
                    </button>
                @else
                    <button type="button" class="btn btn-danger" disabled title="Shopier siparişleri silinemez">
                        <i class="fas fa-trash"></i> Sil (Shopier)
                    </button>
                @endif
            @endif
            <a href="{{ route('orders.index') }}" class="btn btn-secondary">Geri Dön</a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-9">
            @if($isShopier)

                <!-- Shopier Sipariş Detayı -->
                @if($order)
                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-receipt me-2"></i>Sipariş Bilgileri</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Sipariş No</div>
                                    <div class="fw-semibold">{{ $order['id'] ?? '-' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Tarih</div>
                                    <div>{{ isset($order['dateCreated']) ? \Carbon\Carbon::parse($order['dateCreated'])->format('d.m.Y H:i') : '-' }}</div>
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Durum</div>
                                    @if($order['status'] === 'unfulfilled')
                                        <span class="badge bg-warning text-dark">Bekliyor</span>
                                    @else
                                        <span class="badge bg-success">Tamamlandı</span>
                                    @endif
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Ödeme Yöntemi</div>
                                    @if(($order['paymentMethod'] ?? '') === 'cash')
                                        <span class="badge bg-success">Nakit</span>
                                    @elseif(in_array($order['paymentMethod'] ?? '', ['credit_card', 'creditCard']))
                                        <span class="badge bg-primary">Kredi Kartı</span>
                                    @elseif(in_array($order['paymentMethod'] ?? '', ['bank_transfer', 'bankTransfer']))
                                        <span class="badge bg-info">Havale/EFT</span>
                                    @elseif(in_array($order['paymentMethod'] ?? '', ['debitCard', 'debit_card']))
                                        <span class="badge bg-info">Banka Kartı</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $order['paymentMethod'] ?? '-' }}</span>
                                    @endif
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Ödeme Durumu</div>
                                    @if(($order['paymentStatus'] ?? '') === 'paid')
                                        <span class="badge bg-success">Ödendi</span>
                                    @else
                                        <span class="badge bg-danger">Ödenmedi</span>
                                    @endif
                                </div>
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Taksit</div>
                                    <div>{{ !empty($order['installments']) ? 'Evet' : 'Hayır' }}</div>
                                </div>
                            </div>
                            <hr class="my-3">
                            <div class="row g-3">
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small text-uppercase mb-1">Alt Toplam</div>
                                    <div class="fw-semibold">{{ number_format($order['totals']['subtotal'] ?? 0, 2) }} {{ $order['currency'] ?? 'TRY' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small text-uppercase mb-1">Kargo</div>
                                    <div>{{ number_format($order['totals']['shipping'] ?? 0, 2) }} {{ $order['currency'] ?? 'TRY' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small text-uppercase mb-1">İndirim</div>
                                    <div>{{ number_format($order['totals']['discount'] ?? 0, 2) }} {{ $order['currency'] ?? 'TRY' }}</div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted small text-uppercase mb-1">Genel Toplam</div>
                                    <div class="fw-bold text-primary">{{ number_format($order['totals']['total'] ?? 0, 2) }} {{ $order['currency'] ?? 'TRY' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $ship = $order['shippingInfo'] ?? [];
                        $customerName = trim(($ship['firstName'] ?? '') . ' ' . ($ship['lastName'] ?? ''));
                        $customerPhone = trim($ship['phone'] ?? '');
                        $customerEmail = trim($ship['email'] ?? '');
                        $customerCity = trim($ship['city'] ?? '');
                        $customerDistrict = trim($ship['district'] ?? '');
                        $customerAddress = trim($ship['address'] ?? '');
                        $hasAnyCustomer = $customerName !== '' || $customerPhone !== '' || $customerEmail !== '' || $customerCity !== '' || $customerDistrict !== '' || $customerAddress !== '';
                    @endphp
                    @if($hasAnyCustomer)
                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-person me-2"></i>Müşteri Bilgileri</div>
                        <div class="card-body">
                            <div class="row g-3">
                                @if($customerName !== '')
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Ad Soyad</div>
                                    <div>{{ $customerName }}</div>
                                </div>
                                @endif
                                @if($customerPhone !== '')
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Telefon</div>
                                    <div><a href="tel:{{ $customerPhone }}">{{ $customerPhone }}</a></div>
                                </div>
                                @endif
                                @if($customerEmail !== '')
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">E-posta</div>
                                    <div><a href="mailto:{{ $customerEmail }}">{{ $customerEmail }}</a></div>
                                </div>
                                @endif
                                @if($customerCity !== '')
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">Şehir</div>
                                    <div>{{ $customerCity }}</div>
                                </div>
                                @endif
                                @if($customerDistrict !== '')
                                <div class="col-sm-6 col-md-4">
                                    <div class="text-muted small text-uppercase mb-1">İlçe</div>
                                    <div>{{ $customerDistrict }}</div>
                                </div>
                                @endif
                                @if($customerAddress !== '')
                                <div class="col-12">
                                    <div class="text-muted small text-uppercase mb-1">Adres</div>
                                    <div>{{ $customerAddress }}</div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="card mb-4">
                        <div class="card-header">Ürünler</div>
                        <div class="card-body p-0">

                            @if(!empty($lineItems))
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>Ürün Adı</th>

                                                <th>Seçim</th>
                                                <th>Miktar</th>
                                                <th>Birim Fiyat</th>

                                                <th>İskonto</th>
                                                <th>Toplam</th>
                                            </tr>
                                        </thead>
                                        <tbody>

                                            @foreach($lineItems as $i => $item)

                                                @php
                                                    $productId = $item['productId'] ?? $item['id'] ?? $item['product_id'] ?? '-';
                                                    $title = $item['title'] ?? $item['name'] ?? $item['product_title'] ?? 'Ürün Adı Alınamadı';
                                                    $type = $item['type'] ?? $item['product_type'] ?? '-';
                                                    $quantity = $item['quantity'] ?? $item['qty'] ?? 1;
                                                    $price = $item['price'] ?? $item['unit_price'] ?? 0;
                                                    $total = $item['total'] ?? $item['subtotal'] ?? ($quantity * $price);
                                                    $productDetail = $item['product_detail'] ?? null;
                                                    // Barcode bilgisini ve yerel görseli al
                                                    $itemBarcode = $item['barcode'] ?? null;
                                                    $barcode = '-';
                                                    $productImage = asset('not_found.png');
                                                    if ($itemBarcode) {
                                                        $barcodeRecord = \App\Models\Barcode::where('barcode', $itemBarcode)->first();
                                                        if ($barcodeRecord) {
                                                            $barcode = $barcodeRecord->barcode;
                                                            $productImage = $barcodeRecord->image_url ?: asset('not_found.png');
                                                        }
                                                    } elseif ($productId && $productId !== '-') {
                                                        $barcodeRecord = \App\Models\Barcode::where('product_id', $productId)->first();
                                                        if ($barcodeRecord) {
                                                            $barcode = $barcodeRecord->barcode;
                                                            $productImage = $barcodeRecord->image_url ?: asset('not_found.png');
                                                        }
                                                    }

                                                @endphp

                                                <tr>
                                                    <td>
                                                            <img style="width: 50px;" src="{{$productImage}}" alt=""></td>
                                                    <td>
                                                        <strong>{{ $title }}</strong>
                                                        @if($productDetail && isset($productDetail['description']))
                                                            <br>
                                                            <small class="text-muted">{{ Str::limit($productDetail['description'], 50) }}</small>
                                                        @endif
                                                        <br>
                                                        <span>{{ $barcode }}</span>
                                                    </td>

                                                    <td>
                                                        @php
                                                            // Shopier siparişleri: selection array
                                                            // Lokal siparişler: selection_title / variation_title alanları
                                                            $selections = $item['selection'] ?? [];
                                                            if (empty($selections) && is_object($item)) {
                                                                $selTitle = $item->selection_title ?? null;
                                                                $varTitle = $item->variation_title ?? null;
                                                                if ($selTitle || $varTitle) {
                                                                    $selections = [[
                                                                        'title' => $selTitle ?? $varTitle ?? '-',
                                                                        'variationTitle' => $varTitle ?? $selTitle ?? '',
                                                                    ]];
                                                                }
                                                            }
                                                        @endphp
                                                        @if(!empty($selections))
                                                            @foreach($selections as $selection)
                                                                <div class="mb-1">
                                                                    <span class="badge bg-info">{{ $selection['variationTitle'] ?? 'Seçim' }}</span>
                                                                    <span class="badge bg-primary">{{ $selection['title'] ?? '-' }}</span>
                                                                </div>
                                                            @endforeach
                                                        @else
                                                            <span class="text-muted">Seçim yok</span>
                                                        @endif
                                                    </td>

                                                    <td>{{ $quantity }} Adet</td>
                                                    <td>{{ number_format($price, 2) }} {{ $order['currency'] ?? 'TRY' }}</td>
                                                    <td>
                                                        @php
                                                            $originalPrice = $item['original_price'] ?? $item['price'] ?? 0;
                                                             $currentPrice = $item['price'] ?? 0;
                                                        @endphp
                                                        @if($originalPrice && $originalPrice > $currentPrice)
                                                            <span class="text-danger fw-bold">
                                                                {{ number_format(($originalPrice - $currentPrice) * $quantity, 2) }} {{ $order['currency'] ?? 'TRY' }}
                                                            </span>
                                                            <br>
                                                            <small>({{ number_format($originalPrice, 2) }} → {{ number_format($currentPrice, 2) }})</small>
                                                        @else
                                                            -
                                                        @endif

                                                    </td>
                                                    <td>{{ number_format($total, 2) }} {{ $order['currency'] ?? 'TRY' }}</td>


                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <div class="p-3 text-center text-muted">
                                    <i class="bi bi-box me-2"></i>
                                    Bu siparişte ürün bilgisi bulunamadı.
                                </div>
                            @endif
                        </div>
                    </div>

                    @if(!empty($order['fulfillments']))
                    <div class="card mb-4">
                        <div class="card-header">Kargo Bilgileri</div>
                        <div class="card-body">
                            @foreach($order['fulfillments'] as $fulfillment)
                            <div class="row mb-2">
                                <div class="col-md-3"><strong>Kargo Firması:</strong> {{ $fulfillment['company'] ?? '-' }}</div>
                                <div class="col-md-3"><strong>Durum:</strong>
                                    @if(($fulfillment['status'] ?? '') === 'shipped')
                                        <span class="badge bg-success">Kargolandı</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Kargo Bekliyor</span>
                                    @endif
                                </div>
                                <div class="col-md-3"><strong>Takip No:</strong> {{ $fulfillment['trackingNumber'] ?? '-' }}</div>
                                <div class="col-md-3"><strong>Kargo Tarihi:</strong> {{ isset($fulfillment['dateCreated']) ? \Carbon\Carbon::parse($fulfillment['dateCreated'])->format('d.m.Y H:i') : '-' }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    @if(!empty($order['note']))
                    <div class="card mb-4">
                        <div class="card-header">Not</div>
                        <div class="card-body">
                            {{ $order['note'] }}
                        </div>
                    </div>
                    @endif
                @else
                    <div class="alert alert-danger">Sipariş bulunamadı veya Shopier API'den alınamadı.</div>
                @endif

            @else
                <!-- Yerel Sipariş Detayı -->
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-receipt me-2"></i>Sipariş Bilgileri</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Sipariş No</div>
                                <div class="fw-semibold">{{ $order->id }}</div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Tarih</div>
                                <div>{{ $order->created_at ? $order->created_at->format('d.m.Y H:i') : '-' }}</div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Durum</div>
                                @if($order->status === 'fulfilled')
                                    <span class="badge bg-success">Tamamlandı</span>
                                @else
                                    <span class="badge bg-warning text-dark">Bekliyor</span>
                                @endif
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Sipariş Türü</div>
                                @if($order->order_type === 'store')
                                    <span class="badge bg-success">Mağaza</span>
                                @else
                                    <span class="badge bg-info">İnternet</span>
                                @endif
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Ödeme Yöntemi</div>
                                <div>{{ $order->payment_method_display }}</div>
                            </div>
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Ödeme Durumu</div>
                                @if($order->is_paid)
                                    <span class="badge bg-success">Ödendi</span>
                                @else
                                    <span class="badge bg-danger">Ödenmedi</span>
                                @endif
                            </div>
                            @if($order->source)
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Kaynak</div>
                                <div>{{ $order->source }}</div>
                            </div>
                            @endif
                            @if($order->personnel)
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Personel</div>
                                <div>{{ $order->personnel->name }}</div>
                            </div>
                            @endif
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Para Birimi</div>
                                <div>{{ $order->currency }}</div>
                            </div>
                        </div>
                        @php
                            $cashAmount = (float) ($order->crash ?? $order->cash ?? 0);
                            $creditCardAmount = (float) ($order->credit_card ?? 0);
                            $bankTransferAmount = (float) ($order->bank_transfer ?? 0);
                            $hasPaymentBreakdown = $cashAmount > 0 || $creditCardAmount > 0 || $bankTransferAmount > 0;
                        @endphp
                        @if($hasPaymentBreakdown)
                        <hr class="my-3">
                        <div class="row g-2">
                            <div class="col-12"><span class="text-muted small text-uppercase">Ödeme Kırılımı</span></div>
                            <div class="col-12">
                                @if($cashAmount > 0)
                                    <span class="badge bg-success me-2">Nakit: {{ number_format($cashAmount, 2) }} {{ $order->currency }}</span>
                                @endif
                                @if($creditCardAmount > 0)
                                    <span class="badge bg-primary me-2">Kredi Kartı: {{ number_format($creditCardAmount, 2) }} {{ $order->currency }}</span>
                                @endif
                                @if($bankTransferAmount > 0)
                                    <span class="badge bg-info">Havale/EFT: {{ number_format($bankTransferAmount, 2) }} {{ $order->currency }}</span>
                                @endif
                            </div>
                        </div>
                        @endif
                        <hr class="my-3">
                        <div class="row g-3">
                            <div class="col-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Alt Toplam</div>
                                <div>{{ number_format($order->subtotal ?? $order->total, 2) }} {{ $order->currency }}</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Genel Toplam</div>
                                <div class="fw-bold text-primary">{{ number_format($order->total, 2) }} {{ $order->currency }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $localName = trim($order->customer_first_name . ' ' . $order->customer_last_name);
                    $localPhone = trim($order->customer_phone ?? '');
                    $localAddress = trim($order->shipping_address ?? '');
                    $hasLocalCustomer = $localName !== '' || $localPhone !== '' || $localAddress !== '';
                @endphp
                @if($hasLocalCustomer)
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-person me-2"></i>Müşteri Bilgileri</div>
                    <div class="card-body">
                        <div class="row g-3">
                            @if($localName !== '')
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Ad Soyad</div>
                                <div>{{ $localName }}</div>
                            </div>
                            @endif
                            @if($localPhone !== '')
                            <div class="col-sm-6 col-md-4">
                                <div class="text-muted small text-uppercase mb-1">Telefon</div>
                                <div><a href="tel:{{ $localPhone }}">{{ $localPhone }}</a></div>
                            </div>
                            @endif
                            @if($localAddress !== '')
                            <div class="col-12">
                                <div class="text-muted small text-uppercase mb-1">Adres</div>
                                <div>{{ $localAddress }}</div>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endif

                <div class="card mb-4">
                    <div class="card-header">Ürünler</div>
                    <div class="card-body p-0">
                        @if($order->lineItems->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Ürün Adı</th>
                                            <th>Seçim</th>
                                            <th>Miktar</th>
                                            <th>Birim Fiyat</th>
                                            <th>İskonto</th>
                                            <th>Toplam</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($order->lineItems as $i => $item)
                                            <tr>
                                                @php
                                                    // Yerel siparişler için görsel alma mantığı
                                                    if ($item->image_url) {
                                                        $productImage = $item->image_url;
                                                    } elseif ($item->barcode) {
                                                        $barcodeRecord = \App\Models\Barcode::where('barcode', $item->barcode)->first();
                                                        $productImage = $barcodeRecord && $barcodeRecord->image_url ? $barcodeRecord->image_url : asset('not_found.png');
                                                    } else {
                                                        $productImage = asset('not_found.png');
                                                    }

                                                    // Varyant bilgisini product_title'dan parse et
                                                    $displayTitle = $item->product_title;
                                                    $selectionBadges = [];
                                                    if (str_contains($displayTitle, ' - ')) {
                                                        $parts = explode(' - ', $displayTitle);
                                                        $variantPart = array_pop($parts);
                                                        $displayTitle = implode(' - ', $parts);
                                                        // "BEDEN / M" veya "RENK / Siyah" formatı
                                                        $selections = explode(',', $variantPart);
                                                        foreach ($selections as $sel) {
                                                            $sel = trim($sel);
                                                            if (str_contains($sel, ' / ')) {
                                                                [$label, $value] = explode(' / ', $sel, 2);
                                                                $selectionBadges[] = ['label' => trim($label), 'value' => trim($value)];
                                                            } elseif (!empty($sel)) {
                                                                $selectionBadges[] = ['label' => $sel, 'value' => null];
                                                            }
                                                        }
                                                    }
                                                @endphp
                                                <td>
                                                    <img style="width: 50px;" src="{{$productImage}}" alt="">
                                                </td>
                                                <td>
                                                    <strong>{{ $displayTitle }}</strong>
                                                    <br><small class="text-muted">{{ $item->barcode }}</small>
                                                </td>
                                                <td>
                                                    @if(count($selectionBadges) > 0)
                                                        @foreach($selectionBadges as $badge)
                                                            <span class="badge bg-primary me-1">{{ $badge['label'] }}</span>
                                                            @if($badge['value'])
                                                                <span class="badge bg-dark me-1">{{ $badge['value'] }}</span>
                                                            @endif
                                                        @endforeach
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>{{ $item->quantity }} Adet</td>
                                                <td>{{ number_format($item->price, 2) }} {{ $order->currency }}</td>
                                                <td>
                                                    @if($item->original_price && $item->original_price > $item->price)
                                                        <span class="text-danger fw-bold">
                                                            {{ number_format(($item->original_price - $item->price) * $item->quantity, 2) }} {{ $order->currency }}
                                                        </span>
                                                        <br>
                                                        <small>({{ number_format($item->original_price, 2) }} → {{ number_format($item->price, 2) }})</small>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                                <td>{{ number_format($item->total, 2) }} {{ $order->currency }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if($order->lineItems->sum(function($item){ return ($item->original_price && $item->original_price > $item->price) ? ($item->original_price - $item->price) * $item->quantity : 0; }) > 0)
                                <div class="alert alert-info mt-3">
                                    Toplam İskonto: <strong>{{ number_format($order->lineItems->sum(function($item){ return ($item->original_price && $item->original_price > $item->price) ? ($item->original_price - $item->price) * $item->quantity : 0; }), 2) }} {{ $order->currency }}</strong> uygulandı.
                                </div>
                            @endif
                        @else
                            <div class="p-3 text-center text-muted">
                                <i class="bi bi-box me-2"></i>
                                Bu siparişte ürün bulunamadı.
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Kargo İşlemleri Bölümü -->
                @php
                    $shippingRecords = \App\Models\InternetOrderShipping::where('order_id', $order->id)->get();
                @endphp

                @if($shippingRecords->count() > 0)
                <div class="card mb-4">
                    <div class="card-header">Kargo İşlemleri</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kargo Veriliş Tarihi</th>
                                        <th>Takip Linki</th>
                                        <th>Kargo Firması</th>
                                        <th>Durum</th>
                                        <th>Kargo Ücreti</th>
                                        @if($order->order_type !== 'store')
                                            <th>Takip No</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($shippingRecords as $shipping)
                                        <tr>
                                            <td>
                                                @if($shipping->date_dispatched)
                                                    {{ \Carbon\Carbon::parse($shipping->date_dispatched)->format('d.m.Y H:i') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                @if($shipping->tracking_url)
                                                    <a href="{{ $shipping->tracking_url }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-external-link-alt me-1"></i>Takip Linki
                                                    </a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $shipping->company ?? '-' }}</td>
                                            <td>
                                                @if($shipping->status === 'shipped')
                                                    <span class="badge bg-success">Kargolandı</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Kargo Bekliyor</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($shipping->cost)
                                                    {{ number_format($shipping->cost, 2) }} {{ $shipping->currency ?? 'TRY' }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            @if($order->order_type !== 'store')
                                                <td>{{ $shipping->tracking_number ?? '-' }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                @if($order->note)
                <div class="card mb-4">
                    <div class="card-header">Not</div>
                    <div class="card-body">
                        {{ $order->note }}
                    </div>
                </div>
                @endif
            @endif
        </div>

        <!-- Hızlı İşlemler Sidebar -->
        <div class="col-md-3">
            <div class="card">
                <div class="card-header">
                    <h6 class="card-title mb-0">Hızlı İşlemler</h6>
                </div>
                <div class="card-body">
                    <!-- Siparişi Kapat Butonu -->
                    @if($isShopier && $order && ($order['status'] ?? 'fulfilled') === 'unfulfilled')
                        <form action="{{ route('orders.fulfill', 'SH-' . ($order['id'] ?? $orderId)) }}" method="POST" class="d-grid mb-2">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('Bu siparişi tamamlandı olarak işaretlemek istediğinizden emin misiniz? Bu işlem geri alınamaz.')">
                                <i class="bi bi-check-circle me-1"></i>Siparişi Tamamla
                            </button>
                        </form>
                    @elseif(!$isShopier && $order->status === 'unfulfilled')
                         <form action="{{ route('orders.fulfill', $order->id) }}" method="POST" class="d-grid mb-2">
                            @csrf
                            <button type="submit" class="btn btn-success" onclick="return confirm('Bu siparişi tamamlandı olarak işaretlemek istediğinizden emin misiniz? Bu işlem geri alınamaz.')">
                                <i class="bi bi-check-circle me-1"></i>Siparişi Tamamla
                            </button>
                        </form>
                    @endif

                    <!-- İade Talebi Butonu -->
                    @if($existingRefund)
                        <div class="alert alert-info mb-2">
                            <i class="fas fa-info-circle me-1"></i>
                            Bu sipariş için zaten bir iade talebi mevcut.
                        </div>
                        <a href="{{ route('refunds.show', $existingRefund) }}" class="btn btn-info w-100 mb-2">
                            <i class="fas fa-eye me-1"></i> İade Detayını Görüntüle
                        </a>
                    @else
                        <a href="{{ route('refunds.create', [
                            'order_id' => $isShopier ? ($order['id'] ?? $orderId) : $order->id,
                            'order_type' => $isShopier ? 'shopier' : 'local'
                        ]) }}" class="btn btn-warning w-100 mb-2">
                            <i class="fas fa-undo me-1"></i> İade Talebi Oluştur
                        </a>
                    @endif

                    <!-- Kargo Butonu (Sadece Shopier ve İnternet siparişleri için) -->
                    @if($isShopier || (!$isShopier && $order->order_type === 'internet'))
                        @if($existingShipping)
                            <a href="{{ route('shippings.show', $existingShipping->id) }}" class="btn btn-success w-100 mb-2">
                                <i class="fas fa-eye me-1"></i> Kargo Görüntüle
                            </a>
                            <button type="button" class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#shippingLabelModal">
                                <i class="fas fa-print me-1"></i> Kargo Barkodu Yazdır
                            </button>
                        @else
                            <a href="{{ route('shippings.create', ['order_id' => $orderId]) }}" class="btn btn-danger w-100 mb-2">
                                <i class="fas fa-shipping-fast me-1"></i> Kargo Ekle
                            </a>
                            <button type="button" class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#shippingLabelModal">
                                <i class="fas fa-print me-1"></i> Kargo Barkodu Yazdır
                            </button>
                        @endif
                    @endif



                    <!-- Sipariş Makbuzu Butonu (Tüm sipariş türleri için) -->
                    @if(!$isShopier)
                        <a href="{{ route('orders.receipt', $order->id) }}" class="btn btn-info w-100 mb-2" target="_blank">
                            <i class="fas fa-file-pdf me-1"></i> Sipariş Makbuzu Görüntüle
                        </a>
                        <a href="{{ route('orders.receipt-thermal', $order->id) }}" class="btn btn-warning w-100 mb-2" target="_blank">
                            <i class="fas fa-receipt me-1"></i> Fiş Yazıcısı (7cm)
                        </a>
                    @else
                        <a href="{{ route('orders.receipt', 'SH-' . ($order['id'] ?? $orderId)) }}" class="btn btn-info w-100 mb-2" target="_blank">
                            <i class="fas fa-file-pdf me-1"></i> Sipariş Makbuzu Görüntüle
                        </a>
                        <a href="{{ route('orders.receipt-thermal', 'SH-' . ($order['id'] ?? $orderId)) }}" class="btn btn-warning w-100 mb-2" target="_blank">
                            <i class="fas fa-receipt me-1"></i> Fiş Yazıcısı (7cm)
                        </a>
                    @endif

                    <!-- İadeleri Görüntüle Butonu -->
                    <a href="{{ route('refunds.index', [
                        'order_id' => $isShopier ? ($order['id'] ?? $orderId) : $order->id
                    ]) }}" class="btn btn-secondary w-100 mb-2">
                        <i class="fas fa-list me-1"></i> İadeleri Görüntüle
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>



@if($isShopier && $order)
<!-- Ürün Detay Modal -->
<div class="modal fade" id="productDetailModal" tabindex="-1" aria-labelledby="productDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="productDetailModalLabel">Ürün Detayı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="productDetailContent">
                <!-- İçerik JavaScript ile doldurulacak -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>

<script>
function showProductDetail(productId) {
    // Ürün detayını bul
    const lineItems = @json($order['lineItems'] ?? []);
    const item = lineItems.find(item => item.productId === productId);

    if (item && item.product_detail) {
        const detail = item.product_detail;
        let content = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Ürün Bilgileri</h6>
                    <p><strong>ID:</strong> ${detail.id || '-'}</p>
                    <p><strong>Başlık:</strong> ${detail.title || '-'}</p>
                    <p><strong>Durum:</strong> ${detail.status || '-'}</p>
                    <p><strong>Fiyat:</strong> ${detail.price || '0.00'} ${detail.currency || 'TRY'}</p>
                    <p><strong>Stok:</strong> ${detail.stock || '0'}</p>
                </div>
                <div class="col-md-6">
                    <h6>Detaylar</h6>
                    <p><strong>Açıklama:</strong></p>
                    <p>${detail.description || 'Açıklama yok'}</p>
                </div>
            </div>
        `;

        // Seçim bilgileri varsa göster
        if (item.selection && item.selection.length > 0) {
            content += `
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Seçim Bilgileri</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Varyasyon</th>
                                        <th>Seçim</th>
                                        <th>ID</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            item.selection.forEach(selection => {
                content += `
                    <tr>
                        <td><span class="badge bg-info">${selection.variationTitle || 'Varyasyon'}</span></td>
                        <td><span class="badge bg-primary">${selection.title || '-'}</span></td>
                        <td><small class="text-muted">${selection.id || '-'}</small></td>
                    </tr>
                `;
            });

            content += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
        }

        // Varyantlar varsa göster
        if (detail.variants && detail.variants.length > 0) {
            content += `
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Varyantlar</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Varyant</th>
                                        <th>Stok</th>
                                        <th>Durum</th>
                                    </tr>
                                </thead>
                                <tbody>
            `;

            detail.variants.forEach(variant => {
                const stockStatus = variant.stockStatus === 'inStock' ?
                    '<span class="badge bg-success">Stokta</span>' :
                    '<span class="badge bg-danger">Stok Yok</span>';

                content += `
                    <tr>
                        <td>${variant.selectionTitle ? variant.selectionTitle.join(', ') : variant.title || variant.name || '-'}</td>
                        <td>${variant.stockQuantity || '0'}</td>
                        <td>${stockStatus}</td>
                    </tr>
                `;
            });

            content += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
        }

        document.getElementById('productDetailContent').innerHTML = content;
        new bootstrap.Modal(document.getElementById('productDetailModal')).show();
    } else {
        alert('Ürün detayı bulunamadı!');
    }
}
</script>
@endif
@endsection

<!-- Kargo Barkodu Yazdır Modal -->
<div class="modal fade" id="shippingLabelModal" tabindex="-1" aria-labelledby="shippingLabelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shippingLabelModalLabel">Kargo Barkodu Yazdır</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="shippingLabelForm">
                    <div class="mb-3">
                        <label for="payment_type" class="form-label">Ödeme Türü</label>
                        <select class="form-select" id="payment_type" name="payment_type" onchange="toggleCodAmount()">
                            <option value="prepaid">Peşin</option>
                            <option value="cod">Kapıda Ödeme</option>
                        </select>
                    </div>
                    <div class="mb-3" id="cod_amount_div" style="display: none;">
                        <label for="cod_amount" class="form-label">Kapıda Ödeme Tutarı (TL)</label>
                        <input type="number" class="form-control" id="cod_amount" name="cod_amount" step="0.01" min="0" value="{{ $isShopier ? ($order['totals']['total'] ?? 0) : ($order->total ?? 0) }}">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" onclick="printShippingLabel()">Yazdır</button>
            </div>
        </div>
    </div>
</div>

<script>
// Modal açıldığında çalışacak fonksiyon
document.addEventListener('DOMContentLoaded', function() {
    const shippingLabelModal = document.getElementById('shippingLabelModal');
    if (shippingLabelModal) {
        shippingLabelModal.addEventListener('show.bs.modal', function() {
            console.log('Kargo barkodu modal açıldı');
        });
    }
});

function toggleCodAmount() {
    const paymentType = document.getElementById('payment_type').value;
    const codAmountDiv = document.getElementById('cod_amount_div');

    if (paymentType === 'cod') {
        codAmountDiv.style.display = 'block';
    } else {
        codAmountDiv.style.display = 'none';
    }
}

function printShippingLabel() {
    console.log('printShippingLabel çağrıldı');

    const form = document.getElementById('shippingLabelForm');
    const formData = new FormData(form);

    // URL parametrelerini oluştur
    const params = new URLSearchParams();
    params.append('payment_type', formData.get('payment_type'));
    if (formData.get('payment_type') === 'cod') {
        params.append('cod_amount', formData.get('cod_amount'));
    }

    // PDF URL'ini oluştur
    const url = '{{ route("orders.print-shipping-label", $orderId) }}?' + params.toString();
    console.log('PDF URL:', url);

    // Yeni sekmede PDF'i aç
    window.open(url, '_blank');

    // Modal'ı kapat
    const modal = bootstrap.Modal.getInstance(document.getElementById('shippingLabelModal'));
    if (modal) {
        modal.hide();
    }
}
</script>
