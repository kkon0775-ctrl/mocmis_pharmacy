<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransferItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_transfer_id',
        'medicine_id',
        'source_batch_id',
        'destination_batch_id',
        'requested_quantity',
        'transferred_quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'requested_quantity' => 'integer',
            'transferred_quantity' => 'integer',
        ];
    }

    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function sourceBatch()
    {
        return $this->belongsTo(MedicineBatch::class, 'source_batch_id');
    }

    public function destinationBatch()
    {
        return $this->belongsTo(MedicineBatch::class, 'destination_batch_id');
    }
}
