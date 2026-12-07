<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'medicine_id',
        'batch_id',
        'warehouse_id',
        'type',
        'reference_type',
        'reference_id',
        'reference_number',
        'quantity',
        'previous_stock',
        'current_stock',
        'user_id',
        'movement_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'quantity' => 'integer',
            'previous_stock' => 'integer',
            'current_stock' => 'integer',
        ];
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function batch()
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function getTypeBadgeAttribute(): array
    {
        return match ($this->type) {
            'RECEIVING' => [
                'text' => 'ទទួលចូល (Receiving)',
                'class' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800'
            ],
            'ISSUING' => [
                'text' => 'បញ្ចេញ (Issuing)',
                'class' => 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400 border-blue-200 dark:border-blue-800'
            ],
            'TRANSFER_IN' => [
                'text' => 'ផ្ទេរចូលឃ្លាំង (Transfer +)',
                'class' => 'bg-teal-100 text-teal-700 dark:bg-teal-950/60 dark:text-teal-400 border-teal-200 dark:border-teal-800'
            ],
            'TRANSFER_OUT' => [
                'text' => 'ផ្ទេរចេញទៅឃ្លាំង (Transfer -)',
                'class' => 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-400 border-purple-200 dark:border-purple-800'
            ],
            'ADJUSTMENT_IN' => [
                'text' => 'កែតម្រូវបន្ថែម (Adjust +)',
                'class' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800'
            ],
            'ADJUSTMENT_OUT' => [
                'text' => 'កែតម្រូវកាត់ចេញ (Adjust -)',
                'class' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800'
            ],
            default => [
                'text' => $this->type,
                'class' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300'
            ]
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type_badge['text'];
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return $this->type_badge['class'];
    }

    public function getIsIncomingAttribute(): bool
    {
        return in_array($this->type, ['RECEIVING', 'ADJUSTMENT_IN', 'TRANSFER_IN'], true);
    }
}
