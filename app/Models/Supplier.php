<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'tax_number',
        'notes'
    ];

    /**
     * Get the barcodes for this supplier
     */
    public function barcodes()
    {
        return $this->hasMany(Barcode::class);
    }

    /**
     * Get the supplier movements for this supplier
     */
    public function supplierMovements()
    {
        return $this->hasMany(SupplierMovement::class);
    }
}
