<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSequentialNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockIssuing extends Model
{
    use HasFactory, GeneratesSequentialNumber;

    protected $fillable = [
        'issuing_number',
        'issuing_date',
        'warehouse_id',
        'receiving_department',
        'purpose',
        'issued_by',
        'approved_by',
        'approved_at',
        'cancelled_by',
        'cancelled_at',
        'notes',
        'approval_notes',
        'pending_items',
        'status',
        'approval_status',
    ];

    protected function casts(): array
    {
        return [
            'issuing_date' => 'date',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'pending_items' => 'array',
        ];
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items()
    {
        return $this->hasMany(StockIssuingItem::class, 'stock_issuing_id');
    }

    public function getStatusBadgeAttribute(): array
    {
        if ($this->status === 'cancelled') {
            return [
                'text' => 'បានបោះបង់ (Cancelled)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400',
            ];
        }

        return match ($this->approval_status) {
            'pending' => [
                'text' => 'រង់ចាំការអនុម័ត (Pending Approval)',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400',
            ],
            'rejected' => [
                'text' => 'បានបដិសេធ (Rejected)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400',
            ],
            default => [
                'text' => 'បានអនុម័ត និងកាត់ស្តុក (FEFO)',
                'class' => 'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-400',
            ],
        };
    }

    public static function generateNumber(int $offset = 0): string
    {
        return self::generateNextDocumentNumber('issuing_number', 'ISS', $offset);
    }
}
