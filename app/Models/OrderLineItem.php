<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderLineItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'product_title', 'product_type',
        'selection_id', 'selection_title', 'variation_title', 'options',
        'quantity', 'price', 'original_price', 'total', 'barcode', 'supplier_id','image_url'
    ];

    protected $casts = [
        'options' => 'array',
        'original_price' => 'float',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the barcode associated with the order line item.
     */
    public function barcode()
    {
        return $this->belongsTo(Barcode::class, 'barcode', 'barcode');
    }
}
