<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderFulfillment extends Model
{
    protected $fillable = [
        'order_id', 'status', 'method', 'type', 'date_created', 'date_dispatched',
        'company', 'code', 'tracking_number', 'tracking_url',
        'size', 'size_unit', 'weight', 'weight_unit', 'cost', 'currency'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
