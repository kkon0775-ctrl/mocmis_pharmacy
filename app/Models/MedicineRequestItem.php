<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicineRequestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_request_id',
        'medicine_id',
        'current_stock_snapshot',
        'avg_usage_snapshot',
        'requested_quantity',
        'approved_quantity',
        'is_prioritized',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'current_stock_snapshot' => 'integer',
            'avg_usage_snapshot' => 'integer',
            'requested_quantity' => 'integer',
            'approved_quantity' => 'integer',
            'is_prioritized' => 'boolean',
        ];
    }

    public function request()
    {
        return $this->belongsTo(MedicineRequest::class, 'medicine_request_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }
}
