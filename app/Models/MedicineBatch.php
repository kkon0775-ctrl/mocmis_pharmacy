<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class MedicineBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'warehouse_id',
        'supplier_id',
        'batch_number',
        'manufacturing_date',
        'expiration_date',
        'received_quantity',
        'remaining_quantity',
        'unit_cost',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiration_date' => 'date',
            'unit_cost' => 'decimal:2',
            'received_quantity' => 'integer',
            'remaining_quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MedicineBatch $batch): void {
            if (empty($batch->warehouse_id)) {
                $batch->warehouse_id = Warehouse::defaultMainId();
            }
        });
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function receivingItems()
    {
        return $this->hasMany(StockReceivingItem::class, 'batch_id');
    }

    public function issuingItems()
    {
        return $this->hasMany(StockIssuingItem::class, 'batch_id');
    }

    public function adjustmentItems()
    {
        return $this->hasMany(StockAdjustmentItem::class, 'batch_id');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'batch_id');
    }

    public function getDaysUntilExpirationAttribute(): int
    {
        return (int) Carbon::today()->diffInDays($this->expiration_date, false);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiration_date->isPast() || $this->expiration_date->isToday();
    }

    public function getIsNearExpiryAttribute(): bool
    {
        $days = $this->days_until_expiration;
        $nearWindow = Setting::getInt('near_expiry_days', 90);
        return $days > 0 && $days <= $nearWindow;
    }

    public function getExpirationStatusAttribute(): string
    {
        $days = $this->days_until_expiration;
        $nearWindow = Setting::getInt('near_expiry_days', 90);
        if ($days <= 0) {
            return 'expired';
        }
        if ($days <= 30) {
            return 'expiring_30';
        }
        if ($days <= 60) {
            return 'expiring_60';
        }
        if ($days <= $nearWindow) {
            return 'expiring_90';
        }
        return 'good';
    }

    public function getExpirationBadgeAttribute(): array
    {
        $days = $this->days_until_expiration;
        $nearWindow = Setting::getInt('near_expiry_days', 90);
        if ($days <= 0) {
            return [
                'text' => 'ផុតកំណត់ហើយ (Expired)',
                'class' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800'
            ];
        }
        if ($days <= 30) {
            return [
                'text' => "នៅសល់ {$days} ថ្ងៃ (ជិតផុតកំណត់)",
                'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800'
            ];
        }
        if ($days <= 60) {
            return [
                'text' => "នៅសល់ {$days} ថ្ងៃ",
                'class' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/60 dark:text-yellow-400 border-yellow-200 dark:border-yellow-800'
            ];
        }
        if ($days <= $nearWindow) {
            return [
                'text' => "នៅសល់ {$days} ថ្ងៃ",
                'class' => 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400 border-blue-200 dark:border-blue-800'
            ];
        }
        return [
            'text' => "ធម្មតា ({$days} ថ្ងៃ)",
            'class' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800'
        ];
    }

    public function scopeAvailableForIssue($query)
    {
        return $query->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->where('expiration_date', '>', Carbon::today())
            ->orderBy('expiration_date', 'asc'); // FEFO
    }

    public function scopeExpired($query)
    {
        return $query->where('expiration_date', '<=', Carbon::today())
            ->where('remaining_quantity', '>', 0);
    }

    public function scopeExpiringWithin($query, int $days)
    {
        return $query->where('remaining_quantity', '>', 0)
            ->whereBetween('expiration_date', [Carbon::today()->addDay(), Carbon::today()->addDays($days)])
            ->orderBy('expiration_date', 'asc');
    }
}
