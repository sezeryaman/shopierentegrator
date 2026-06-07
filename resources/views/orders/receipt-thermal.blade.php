<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Fiş #{{ $order_id }}</title>
    <style>
        @page {
            size: 204px 595pt; /* 72mm x A4 height */
            margin: 5pt 5pt 15pt 5pt; /* Üst, sağ, alt (bıçak payı), sol */
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8pt;
            line-height: 1.2;
            margin: 0;
            padding: 0;
            color: #000;
            width: 194px; /* 72mm - margins */
        }
        .receipt-container {
            width: 100%;
            text-align: center;
        }
        .header {
            text-align: center;
            margin-bottom: 10pt;
            border-bottom: 1pt solid #000;
            padding-bottom: 5pt;
        }
        .header h1 {
            font-size: 12pt;
            font-weight: bold;
            margin: 0 0 3pt 0;
        }
        .header p {
            font-size: 8pt;
            margin: 0;
            color: #666;
        }
        .order-info {
            margin-bottom: 10pt;
            text-align: left;
        }
        .info-row {
            margin-bottom: 2pt;
            font-size: 7pt;
        }
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 55pt;
        }
        .info-value {
            font-weight: bold;
            display: inline-block;
            
        }
        .products-section {
            margin-bottom: 10pt;
            text-align: left;
        }
        .product-item {
            margin-bottom: 3pt;
            border-bottom: 1pt dotted #ccc;
            padding-bottom: 2pt;
        }
        .product-name {
            font-weight: bold;
            font-size: 8pt;
            margin-bottom: 1pt;
            word-wrap: break-word;
            color: #000;
        }
        .product-details {
            display: flex;
            justify-content: space-between;
            font-size: 9pt;
            color: #000;
        }
        .product-barcode {
         
            font-size: 9pt;
            color: #000 !important;
        }
        .summary {
            margin-top: 10pt;
         
            padding-top: 5pt;
            text-align: left;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2pt;
            font-size: 7pt;
        }
        .summary-label {
            font-weight: bold;
        }
        .summary-value {
            font-weight: bold;
        }
        .total-row {
            font-size: 9pt;
            font-weight: bold;
            padding-top: 3pt;
            margin-top: 3pt;
        }
        .footer {
            margin-top: 15pt;
            text-align: center;
            font-size: 6pt;
            color: #666;
            border-top: 1pt solid #ccc;
            padding-top: 5pt;
        }
        .divider {
            border-top: 1pt dashed #000;
            margin: 5pt 0;
        }
        @media print {
            body {
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Başlık -->
        <div class="header">
            <h1>EBVİP STORE</h1>
        </div>

        <!-- Sipariş Bilgileri -->
        <div class="order-info">
            <div class="info-row">
                <span class="info-label">Tarih: </span>
                <span class="info-value">{{ $created_at }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Müşteri: </span>
                <span class="info-value">{{ $customer_name }}</span>
            </div>
            @if($customer_phone)
            <div class="info-row">
                <span class="info-label">Tel: </span>
                <span class="info-value">{{ $customer_phone }}</span>
            </div>
            @endif
        </div>

        <div class="divider"></div>

        <!-- Ürünler -->
        <div class="products-section">
            @foreach($items as $item)
                <div class="product-item">
                    <div class="product-name">
                        {{ $item['product_title'] ?? 'Ürün' }}
                    </div>
                    <div class="product-details">
                        <span>{{ $item['quantity'] }} x {{ number_format($item['price'], 2) }} {{ $currency }}</span>
                        <span>{{ number_format($item['quantity'] * $item['price'], 2) }} {{ $currency }}</span>
                    </div>
                    @if($item['barcode'])
                    <div class="product-barcode">
                        {{ $item['barcode'] }}
                    </div>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="divider"></div>

        <!-- Özet Bilgiler -->
        <div class="summary">
            <div class="summary-row total-row">
                <span class="summary-label">TOPLAM:</span>
                <span class="summary-value">{{ number_format($total, 2) }} {{ $currency }}</span>
            </div>
        </div>

        <!-- Alt Bilgi -->
        <div class="footer">
            <p>Mali değeri yoktur.</p>
            <p>Teşekkür ederiz!</p>
        </div>
    </div>
</body>
</html> 