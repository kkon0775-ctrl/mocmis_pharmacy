<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSequentialNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory, GeneratesSequentialNumber;

    protected $fillable = [
        'adjustment_number',
        'adjustment_date',
        'adjusted_by',
        'authorized_by',
        'reason',
        'notes',
        'status',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function adjuster()
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function authorizer()
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class, 'stock_adjustment_id');
    }

    public static function generateNumber(int $offset = 0): string
    {
        return self::generateNextDocumentNumber('adjustment_number', 'ADJ', $offset);
    }

    public function getReasonLabelAttribute(): string
    {
        return match ($this->reason) {
            'physical_count' => 'ការរាប់ស្តុកជាក់ស្តែង (Physical Count Discrepancy)',
            'damaged' => 'ខូចគុណភាព/បែកបាក់ (Damaged)',
            'expired' => 'ហួសកាលបរិច្ឆេទប្រើប្រាស់ (Expired)',
            'loss' => 'បាត់បង់ (Loss/Theft)',
            'return' => 'ទំនិញប្រគល់ត្រឡប់ (Return)',
            default => 'ផ្សេងៗ (Other)',
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'pending' => [
                'text' => 'រង់ចាំអនុម័ត (Pending Approval)',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400',
            ],
            'rejected' => [
                'text' => 'បានបដិសេធ (Rejected)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400',
            ],
            default => [
                'text' => 'បានអនុម័ត និងកែប្រែក្នុងប្រព័ន្ធ',
                'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400',
            ],
        };
    }
}
