<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Refund extends Model
{
    use HasFactory;

    protected $fillable = [
        'shopier_id',
        'type',
        'status',
        'order_id',
        'order_type',
        'date_created',
        'date_refunded',
        'currency',
        'total',
        'reason',
        'items'
    ];

    protected $casts = [
        'date_created' => 'datetime',
        'date_refunded' => 'datetime',
        'total' => 'decimal:2',
        'items' => 'array'
    ];

    /**
     * Get the order that owns the refund
     */
    public function order()
    {
        // Eğer order_type shopier ise shopier_id ile ilişki kur
        if ($this->order_type === 'shopier') {
            return $this->belongsTo(Order::class, 'order_id', 'shopier_id');
        }
        
        // Yerel siparişler için order_id ile id arasında ilişki kur
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * Get status display text
     */
    public function getStatusTextAttribute()
    {
        return match($this->status) {
            'pending' => 'Beklemede',
            'failed' => 'Başarısız',
            'succeeded' => 'Başarılı',
            default => 'Bilinmiyor'
        };
    }

    /**
     * Get type display text
     */
    public function getTypeTextAttribute()
    {
        return match($this->type) {
            'full' => 'Tam İade',
            'partial' => 'Kısmi İade',
            default => 'Bilinmiyor'
        };
    }

    /**
     * Get order type display text
     */
    public function getOrderTypeTextAttribute()
    {
        return match($this->order_type) {
            'shopier' => 'Shopier',
            'local' => 'Yerel Sipariş',
            'store' => 'Mağaza',
            'internet' => 'İnternet',
            default => 'Bilinmiyor'
        };
    }

    /**
     * Scope for pending refunds
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for succeeded refunds
     */
    public function scopeSucceeded($query)
    {
        return $query->where('status', 'succeeded');
    }

    /**
     * Scope for failed refunds
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }
}
