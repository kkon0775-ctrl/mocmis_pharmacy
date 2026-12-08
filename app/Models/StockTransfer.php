<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSequentialNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransfer extends Model
{
    use HasFactory, GeneratesSequentialNumber;

    protected $fillable = [
        'transfer_number',
        'transfer_date',
        'source_warehouse_id',
        'destination_warehouse_id',
        'requested_by',
        'required_approvals',
        'transfer_reason',
        'status',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'transfer_date' => 'date',
            'completed_at' => 'datetime',
            'required_approvals' => 'integer',
        ];
    }

    public function sourceWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'source_warehouse_id');
    }

    public function destinationWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'destination_warehouse_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function items()
    {
        return $this->hasMany(StockTransferItem::class, 'stock_transfer_id');
    }

    public function approvals()
    {
        return $this->hasMany(StockTransferApproval::class, 'stock_transfer_id')->orderBy('step_number');
    }

    public static function generateNumber(int $offset = 0): string
    {
        return self::generateNextDocumentNumber('transfer_number', 'TRF', $offset);
    }

    public function getApprovedCountAttribute(): int
    {
        if ($this->relationLoaded('approvals')) {
            return $this->approvals->where('decision', 'approved')->count();
        }

        return $this->approvals()->where('decision', 'approved')->count();
    }

    public function canUserApprove(User $user): bool
    {
        if (!in_array($this->status, ['pending', 'partially_approved'], true)) {
            return false;
        }

        if (!$user->hasPermission('transfers.approve')) {
            return false;
        }

        $alreadyDecided = $this->relationLoaded('approvals')
            ? $this->approvals->contains('approver_id', $user->id)
            : $this->approvals()->where('approver_id', $user->id)->exists();

        return !$alreadyDecided;
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'pending' => [
                'text' => "រង់ចាំអនុម័ត (0/{$this->required_approvals})",
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400 dark:border-amber-800',
            ],
            'partially_approved' => [
                'text' => "អនុម័តមួយផ្នែក ({$this->approved_count}/{$this->required_approvals})",
                'class' => 'bg-indigo-100 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-400 dark:border-indigo-800',
            ],
            'completed' => [
                'text' => 'បានផ្ទេររួចរាល់ (Completed)',
                'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800',
            ],
            'rejected' => [
                'text' => 'បានបដិសេធ (Rejected)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400 dark:border-rose-800',
            ],
            'cancelled' => [
                'text' => 'បានបោះបង់ (Cancelled)',
                'class' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400',
            ],
            default => [
                'text' => $this->status,
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
            ],
        };
    }

    public const REASON_LABELS = [
        'shortage_replenishment' => 'បំពេញស្តុកខ្វះខាតតាមតម្រូវការ (Shortage / Replenishment)',
        'stagnant_transfer'      => 'ផ្ទេរឱសថកកស្ទះ (Stagnant Medicine Transfer)',
        'other'                  => 'មូលហេតុផ្សេងៗ (Other)',
    ];

    public function getReasonLabelAttribute(): ?string
    {
        if (empty($this->transfer_reason)) {
            return null;
        }

        return self::REASON_LABELS[$this->transfer_reason] ?? $this->transfer_reason;
    }
}
