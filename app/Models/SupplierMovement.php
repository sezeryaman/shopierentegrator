<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'barcode_id',
        'quantity',
        'unit_cost',
        'total_cost',
        'movement_date',
        'notes'
    ];

    protected $casts = [
        'movement_date' => 'date',
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2'
    ];

    /**
     * Get the supplier for this movement
     */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Get the barcode for this movement
     */
    public function barcode()
    {
        return $this->belongsTo(Barcode::class);
    }

    /**
     * Calculate total cost before saving
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($movement) {
            $movement->total_cost = $movement->quantity * $movement->unit_cost;
        });

        static::updating(function ($movement) {
            $movement->total_cost = $movement->quantity * $movement->unit_cost;
        });
    }
}
