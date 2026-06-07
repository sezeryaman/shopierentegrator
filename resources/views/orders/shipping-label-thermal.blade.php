<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Kargo Etiketi</title>
    <style>
        @page {
            size: 141pt 85pt; /* 50mm x 30mm */
            margin: 2pt;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 5pt;
            line-height: 1.1;
            margin: 0;
            padding: 0;
            color: #000;
            width: 137pt; /* 50mm - margins */
            height: 81pt; /* 30mm - margins */
        }
        .shipping-label {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }
      
        .header {
            font-size: 6pt;
            font-weight: bold;
            margin-bottom: 2pt;
            padding-bottom: 10px;
            padding-top: 10px;
        }
        .content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            text-align: left;
            font-size: 5pt;
            line-height: 1.0;
        }
        .info-row {
            margin-bottom: 1pt;
            word-wrap: break-word;
        }
        .info-label {
            font-weight:normal;
          
            width: 25pt;
        }
        .info-value {
            font-weight: bold;
          
        }
        .payment-info {
            font-weight: bold;
            margin-top: 2pt;
            padding-top: 1pt;
            border-top: 1pt solid #000;
            font-size: 6pt;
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
    <div class="shipping-label">
        <!-- Başlık -->
        <div class="header">
            EBVİP STORE
        </div>
        
        <!-- İçerik -->
        <div class="content">
            <div class="info-row">
                <span class="info-label">Müşteri:</span>
                <span class="info-value" >{{ $customerName }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Tel:</span>
                <span class="info-value" >{{ $customerPhone }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Adres:</span>
                <span class="info-value" >{{ $customerAddress }}</span>
            </div>
            @if($customerCity || $customerDistrict)
            <div class="info-row">
                <span class="info-label">İl/İlçe:</span>
                <span class="info-value" >{{ $customerCity }}{{ $customerCity && $customerDistrict ? '/' : '' }}{{ $customerDistrict }}</span>
            </div>
            @endif
        </div>
        
        <!-- Ödeme Bilgisi -->
        <div class="payment-info">
            {{ $paymentInfo }}
        </div>
    </div>
</body>
</html> 