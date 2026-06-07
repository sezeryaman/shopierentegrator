<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OptimizationRun extends Model
{
    protected $fillable = [
        'status',
        'started_at',
        'completed_at',
        'total_scanned',
        'total_synced',
        'total_updated',
        'total_barcodes_assigned',
        'total_cleaned',
        'trigger_type',
        'error_message',
        'details',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'details' => 'array',
    ];

    public function getDurationAttribute(): ?string
    {
        if (!$this->completed_at || !$this->started_at) {
            return null;
        }
        $seconds = $this->completed_at->diffInSeconds($this->started_at);
        if ($seconds < 60) {
            return $seconds . 's';
        }
        return floor($seconds / 60) . 'dk ' . ($seconds % 60) . 's';
    }
}
