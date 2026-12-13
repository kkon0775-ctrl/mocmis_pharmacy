<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSequentialNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockReceiving extends Model
{
    use HasFactory, GeneratesSequentialNumber;

    protected $fillable = [
        'receiving_number',
        'supplier_id',
        'warehouse_id',
        'receiving_date',
        'invoice_bill_number',
        'total_amount',
        'received_by',
        'verified_by',
        'verified_at',
        'cancelled_by',
        'cancelled_at',
        'notes',
        'verification_notes',
        'pending_items',
        'status',
        'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'receiving_date' => 'date',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'pending_items' => 'array',
            'total_amount' => 'decimal:2',
        ];
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items()
    {
        return $this->hasMany(StockReceivingItem::class, 'stock_receiving_id');
    }

    public function getStatusBadgeAttribute(): array
    {
        if ($this->status === 'cancelled') {
            return [
                'text' => 'បានបោះបង់ (Cancelled)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400',
            ];
        }

        return match ($this->verification_status) {
            'pending' => [
                'text' => 'រង់ចាំផ្ទៀងផ្ទាត់ (Pending Verification)',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400',
            ],
            'rejected' => [
                'text' => 'ត្រូវបានបដិសេធ (Rejected)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400',
            ],
            default => [
                'text' => 'បានផ្ទៀងផ្ទាត់ និងបញ្ចូលស្តុករួចរាល់',
                'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400',
            ],
        };
    }

    public static function generateNumber(int $offset = 0): string
    {
        return self::generateNextDocumentNumber('receiving_number', 'REC', $offset);
    }

    public function canBeEditedBy(?User $user): bool
    {
        if (! $user || ! $user->hasPermission('stock.receive')) {
            return false;
        }

        if ($this->status === 'cancelled') {
            return false;
        }

        return $user->isAdmin() || $this->verification_status === 'pending';
    }

    public function canBeDeletedBy(?User $user): bool
    {
        if (! $user || ! $user->hasPermission('stock.receive')) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return in_array($this->verification_status, ['pending', 'rejected'], true)
            && $this->status !== 'cancelled';
    }
}
