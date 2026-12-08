<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'location',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function batches()
    {
        return $this->hasMany(MedicineBatch::class, 'warehouse_id');
    }

    public function receivings()
    {
        return $this->hasMany(StockReceiving::class, 'warehouse_id');
    }

    public function issuings()
    {
        return $this->hasMany(StockIssuing::class, 'warehouse_id');
    }

    public function outgoingTransfers()
    {
        return $this->hasMany(StockTransfer::class, 'source_warehouse_id');
    }

    public function incomingTransfers()
    {
        return $this->hasMany(StockTransfer::class, 'destination_warehouse_id');
    }

    public function requests()
    {
        return $this->hasMany(MedicineRequest::class, 'warehouse_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrderedForSelection($query)
    {
        return $query->orderByRaw("CASE WHEN code = 'WH-MAIN' THEN 0 WHEN type = 'main' THEN 1 WHEN type = 'general_pharmacy' THEN 2 WHEN type = 'oi_pharmacy' THEN 3 WHEN type = 'sub' THEN 4 ELSE 5 END")
            ->orderBy('code', 'asc')
            ->orderBy('name', 'asc');
    }

    public const TYPE_LABELS = [
        'main'             => 'ឃ្លាំងធំ (Main Warehouse)',
        'general_pharmacy' => 'ឱសថស្ថានចែកចាយទូទៅ (General Pharmacy)',
        'oi_pharmacy'      => 'ឱសថស្ថានចែកចាយ OI (Pharmacy OI)',
        'sub'              => 'ឃ្លាំងរង (Sub-Warehouse)',
    ];

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function getTotalStockAttribute(): int
    {
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches->where('remaining_quantity', '>', 0)->sum('remaining_quantity');
        }

        return (int) $this->batches()->where('remaining_quantity', '>', 0)->sum('remaining_quantity');
    }

    public static function defaultMainId(): ?int
    {
        return self::where('type', 'main')->where('is_active', true)->value('id')
            ?? self::where('is_active', true)->value('id')
            ?? self::value('id');
    }

    public static function generateNextCode(): string
    {
        $nextNum = (self::max('id') ?? 0) + 1;
        while (self::where('code', 'WH-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT))->exists()) {
            $nextNum++;
        }

        return 'WH-' . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
    }
}
