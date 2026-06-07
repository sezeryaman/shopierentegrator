<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sipariş Makbuzu #{{ $order_id }}</title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            color: #000;
        }
        .receipt-container {
            width: 100%;
            max-width: 180mm;
            margin: 0 auto;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 24px;
            font-weight: bold;
            margin: 0 0 5px 0;
        }
        .header p {
            font-size: 14px;
            margin: 0;
            color: #666;
        }
        .order-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .order-details, .customer-details {
            flex: 1;
        }
        .order-details h3, .customer-details h3 {
            font-size: 14px;
            font-weight: bold;
            margin: 0 0 10px 0;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
        }
        .info-row {
            margin-bottom: 5px;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 80px;
        }
        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .products-table th {
            background-color: #f5f5f5;
            border: 1px solid #000;
            padding: 8px;
            font-size: 11px;
            font-weight: bold;
            text-align: center;
        }
        .products-table td {
            border: 1px solid #ccc;
            padding: 6px;
            font-size: 11px;
            text-align: center;
        }
        .products-table td:first-child {
            text-align: left;
        }
        .products-table .product-name {
            text-align: left;
            font-weight: bold;
        }
        .products-table .variant {
            font-size: 10px;
            color: #666;
        }
        .products-table .barcode {
            font-family: monospace;
            font-size: 10px;
        }
        .products-table .quantity {
            font-weight: bold;
        }
        .products-table .price {
            text-align: right;
        }
        .products-table .total {
            text-align: right;
            font-weight: bold;
        }
        .summary {
            margin-top: 20px;
            border-top: 2px solid #000;
            padding-top: 15px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        .summary-label {
            font-weight: bold;
        }
        .summary-value {
            font-weight: bold;
        }
        .total-row {
            font-size: 16px;
            font-weight: bold;
            border-top: 1px solid #000;
            padding-top: 10px;
            margin-top: 10px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 10px;
        }
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            .products-table th {
                background-color: #f5f5f5 !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Başlık -->
        <div class="header">
            <h1>SİPARİŞ MAKBUZU</h1>
            <p>www.ebvipstore.com</p>
        </div>

        <!-- Sipariş ve Müşteri Bilgileri -->
        <div class="order-info">
            <div class="order-details">
                <h3>Sipariş Bilgileri</h3>
                <div class="info-row">
                    <span class="info-label">Sipariş No:</span>
                    <span>{{ $order_id }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Tarih:</span>
                    <span>{{ $created_at }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Durum:</span>
                    <span>Tamamlandı</span>
                </div>
            </div>
            <div class="customer-details">
                <h3>Müşteri Bilgileri</h3>
                <div class="info-row">
                    <span class="info-label">Ad Soyad:</span>
                    <span>{{ $customer_name }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Telefon:</span>
                    <span>{{ $customer_phone }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Adres:</span>
                    <span>{{ $shipping_address ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Ürün Tablosu -->
        <table class="products-table">
            <thead>
                <tr>
                    <th style="width: 40%;">Ürün Adı</th>
                    <th style="width: 25%;">Barkod</th>
                    <th style="width: 10%;">Adet</th>
                    <th style="width: 12%;">Birim Fiyat</th>
                    <th style="width: 13%;">Toplam</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td class="product-name">
                            {{ $item['product_title'] ?? 'Ürün' }}
                        </td>
                        <td class="barcode">
                            {{ $item['barcode'] }}
                        </td>
                        <td class="quantity">
                            {{ $item['quantity'] }}
                        </td>
                        <td class="price">
                            {{ number_format($item['price'], 2) }} {{ $currency }}
                        </td>
                        <td class="total">
                            {{ number_format($item['quantity'] * $item['price'], 2) }} {{ $currency }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Özet Bilgiler -->
        <div class="summary">
            <div class="summary-row">
                <span class="summary-label">Ara Toplam:</span>
                <span class="summary-value">{{ number_format($total, 2) }} {{ $currency }}</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Kargo:</span>
                <span class="summary-value">0.00 {{ $currency }}</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">İndirim:</span>
                <span class="summary-value">0.00 {{ $currency }}</span>
            </div>
            <div class="summary-row total-row">
                <span class="summary-label">GENEL TOPLAM:</span>
                <span class="summary-value">{{ number_format($total, 2) }} {{ $currency }}</span>
            </div>
        </div>

        <!-- Alt Bilgi -->
        <div class="footer">
            <p>Bu makbuz elektronik olarak oluşturulmuştur.</p>
            <p>Teşekkür ederiz!</p>
        </div>
    </div>
</body>
</html> 