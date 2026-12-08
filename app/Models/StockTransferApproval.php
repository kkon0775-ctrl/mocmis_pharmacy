<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransferApproval extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_transfer_id',
        'approver_id',
        'decision',
        'step_number',
        'comments',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'step_number' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function transfer()
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
