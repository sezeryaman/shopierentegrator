<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Kargo Etiketi</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .shipping-label {
            font-family: 'DejaVu Sans', sans-serif;
            width: 100%;
            max-width: 400px;
            border: 2px solid #000;
            padding: 15px;
            margin: 0 auto;
            background: white;
        }
        .header {
            text-align: center;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid #000;
            padding-bottom: 10px;
        }
        .customer-info {
            margin-bottom: 15px;
        }
        .customer-info div {
            margin-bottom: 5px;
        }
        .payment-info {
            font-weight: bold;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid #000;
        }
        .barcode-area {
            text-align: center;
            margin-top: 20px;
            padding: 10px;
            border: 1px dashed #000;
        }
        .order-number {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin: 10px 0;
        }
        .tracking-number {
            font-size: 12px;
            text-align: center;
            margin: 10px 0;
        }
        @media print {
            @page {
                margin: 0;
                size: A4;
            }
            body { 
                padding: 0 !important; 
                margin: 0 !important;
                background: white !important;
            }
            .shipping-label {
                border: 2px solid #000 !important;
                background: white !important;
            }
        }
    </style>
</head>
<body>
    <div class="shipping-label">
        <div class="header">
            KARGO ETİKETİ
        </div>
        
        <div class="order-number">
            Sipariş No: {{ $orderId }}
        </div>
        
        <div class="customer-info">
            <div><strong>Müşteri:</strong> {{ $customerName }}</div>
            <div><strong>Telefon:</strong> {{ $customerPhone }}</div>
            <div><strong>Adres:</strong> {{ $customerAddress }}</div>
            @if(isset($customerCity) && ($customerCity || $customerDistrict))
            <div><strong>İl/İlçe:</strong> {{ $customerCity }}{{ $customerCity && $customerDistrict ? '/' : '' }}{{ $customerDistrict }}</div>
            @endif
        </div>
        
        <div class="payment-info">
            {{ $paymentInfo }}
        </div>
        
        <div class="tracking-number">
            Takip No: {{ $shipping->tracking_number ?? 'N/A' }}
        </div>
        
        <div class="barcode-area">
            <div style="font-size: 10px; color: #666;">
                Kargo firması tarafından barkod eklenecek
            </div>
        </div>
    </div>
</body>
</html> 