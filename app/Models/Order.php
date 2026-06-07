<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_type', 'shopier_id', 'status', 'payment_status', 'installments', 'date_created', 'currency', 'payment_method',
        'created_at', 'updated_at',
        'subtotal', 'shipping', 'discount', 'total', 'crash', 'credit_card', 'bank_transfer',
        'customer_first_name', 'customer_last_name', 'customer_national_id', 'customer_email', 'customer_phone', 'customer_company',
        'shipping_address', 'shipping_district', 'shipping_city', 'shipping_state', 'shipping_postcode', 'shipping_country',
        'billing_first_name', 'billing_last_name', 'billing_national_id', 'billing_email', 'billing_phone', 'billing_company',
        'billing_tax_office', 'billing_tax_number', 'billing_address', 'billing_district', 'billing_city', 'billing_state', 'billing_postcode', 'billing_country',
        'note', 'source', 'sales_person', 'is_paid',
        'personnel_id'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'crash' => 'decimal:2',
        'credit_card' => 'decimal:2',
        'bank_transfer' => 'decimal:2',
        'is_paid' => 'boolean',
        'date_created' => 'datetime',
    ];

    public function lineItems()
    {
        return $this->hasMany(OrderLineItem::class);
    }

    public function fulfillments()
    {
        return $this->hasMany(OrderFulfillment::class);
    }

    public function personnel()
    {
        return $this->belongsTo(Personnel::class);
    }

    /**
     * Sipariş toplamını güncelle
     */
    public function updateTotal()
    {
        $subtotal = $this->lineItems()->sum('total');
        $this->update([
            'subtotal' => $subtotal,
            'total' => $subtotal + $this->shipping - $this->discount
        ]);
    }

    /**
     * Ödeme yöntemini Türkçe olarak döndür
     */
    public function getPaymentMethodDisplayAttribute()
    {
        // Öncelik: ödeme kırılımı
        $parts = [];
        if ((float) ($this->crash ?? 0) > 0) {
            $parts[] = 'Nakit';
        }
        if ((float) ($this->credit_card ?? 0) > 0) {
            $parts[] = 'Kredi Kartı';
        }
        if ((float) ($this->bank_transfer ?? 0) > 0) {
            $parts[] = 'Havale/EFT';
        }
        if (!empty($parts)) {
            return implode(' + ', $parts);
        }

        // Geriye uyumluluk: payment_method alanı varsa
        $conversion = [
            'credit_card' => 'Kredi Kartı',
            'debit_card' => 'Banka Kartı',
            'cash' => 'Nakit',
            'bank_transfer' => 'Havale/EFT',
            'atDoor' => 'Kapıda Ödeme',
            'online' => 'Online Ödeme',
            // Eski değerler için geriye uyumluluk
            'creditCard' => 'Kredi Kartı',
            'debitCard' => 'Banka Kartı',
            'bankTransfer' => 'Havale/EFT'
        ];
        return $conversion[$this->payment_method] ?? $this->payment_method ?? 'Belirtilmemiş';
    }
}
