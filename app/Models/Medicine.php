<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Medicine extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'barcode',
        'name',
        'generic_name',
        'brand_name',
        'manufacturer_id',
        'category_id',
        'dosage_form',
        'strength',
        'appearance_notes',
        'unit',
        'description',
        'min_stock_level',
        'status',
    ];

    public function category()
    {
        return $this->belongsTo(MedicineCategory::class, 'category_id');
    }

    public function manufacturer()
    {
        return $this->belongsTo(Supplier::class, 'manufacturer_id');
    }

    public function batches()
    {
        return $this->hasMany(MedicineBatch::class, 'medicine_id');
    }

    public function activeBatches()
    {
        return $this->hasMany(MedicineBatch::class, 'medicine_id')
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->where('expiration_date', '>', Carbon::today())
            ->orderBy('expiration_date', 'asc'); // FEFO order
    }

    public function receivingItems()
    {
        return $this->hasMany(StockReceivingItem::class, 'medicine_id');
    }

    public function issuingItems()
    {
        return $this->hasMany(StockIssuingItem::class, 'medicine_id');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'medicine_id');
    }

    public function getTotalStockAttribute(): int
    {
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches
                ->where('remaining_quantity', '>', 0)
                ->sum('remaining_quantity');
        }

        return (int) $this->batches()
            ->where('remaining_quantity', '>', 0)
            ->sum('remaining_quantity');
    }

    public function getAvailableStockAttribute(): int
    {
        if ($this->relationLoaded('batches')) {
            $today = Carbon::today();
            return (int) $this->batches
                ->where('status', 'active')
                ->where('remaining_quantity', '>', 0)
                ->filter(fn ($b) => $b->expiration_date && $b->expiration_date->gt($today))
                ->sum('remaining_quantity');
        }

        // Available for issuing (not expired and remaining > 0)
        return (int) $this->batches()
            ->where('status', 'active')
            ->where('remaining_quantity', '>', 0)
            ->where('expiration_date', '>', Carbon::today())
            ->sum('remaining_quantity');
    }

    public function getTotalReceivedAttribute(): int
    {
        if ($this->relationLoaded('batches')) {
            return (int) $this->batches->sum('received_quantity');
        }

        return (int) $this->batches()->sum('received_quantity');
    }

    public function getTotalIssuedAttribute(): int
    {
        return (int) $this->issuingItems()->sum('quantity');
    }

    public function effectiveMinStockLevel(): int
    {
        if ((int) $this->min_stock_level > 0) {
            return (int) $this->min_stock_level;
        }

        return Setting::getInt('low_stock_threshold', 20);
    }

    public function getStockStatusAttribute(): string
    {
        // Evaluate reorder readiness from usable (active, unexpired) stock rather than physical shelf totals
        $stock = $this->available_stock;
        if ($stock <= 0) {
            return 'out_of_stock';
        }
        if ($stock <= $this->effectiveMinStockLevel()) {
            return 'low_stock';
        }
        return 'in_stock';
    }

    public static function generateNextCode(): string
    {
        $nextNum = (self::max('id') ?? 0) + 1;
        while (self::where('code', 'MED-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT))->exists()) {
            $nextNum++;
        }

        return 'MED-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    public function getStockStatusLabelAttribute(): string
    {
        return match ($this->stock_status) {
            'out_of_stock' => 'អស់ពីស្តុក (Out of Stock)',
            'low_stock' => 'ស្តុកទាប (Low Stock)',
            default => 'មានក្នុងស្តុក (In Stock)',
        };
    }

    public function getStockStatusBadgeClassAttribute(): string
    {
        return match ($this->stock_status) {
            'out_of_stock' => 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border border-rose-200 dark:border-rose-800',
            'low_stock' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-400 border border-amber-200 dark:border-amber-800',
            default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800',
        };
    }

    public function getDiseaseIndicationAttribute(): string
    {
        $map = [
            'CAT-ANTI' => 'រលាកបំពង់ក, រលាកទងសួត, រលាកផ្លូវទឹកនោម, ឆ្លងមេរោគបាក់តេរី',
            'CAT-ANAL' => 'គ្រុនក្តៅ, ឈឺក្បាល, ឈឺសន្លាក់ និងឈឺចាប់ទូទៅ',
            'CAT-CARD' => 'លើសសម្ពាធឈាម, ខ្សោយបេះដូង, លើសជាតិខ្លាញ់',
            'CAT-GAST' => 'រលាកក្រពះ, ដំបៅក្រពះ, ច្រាលអាស៊ីត, ក្អួត/រាក',
            'CAT-RESP' => 'ផ្តាសាយ, ក្អកមានស្លេស្ម, ហឺត, អាឡែស៊ី',
            'CAT-VITA' => 'ខ្វះជាតិទឹក/អេឡិចត្រូលីត្រ, ខ្វះគ្រាប់ឈាម, ខ្សោយកម្លាំង',
            'CAT-DIAB' => 'ជំងឺទឹកនោមផ្អែម (គ្រប់គ្រងជាតិស្ករក្នុងឈាម)',
            'CAT-ANES' => 'ដេរមុខរបួស, វះកាត់, លាងសម្អាតមុខរបួស',
            'CAT-DERM' => 'ផ្សិតស្បែក, រមាស់ស្បែក, រលាកស្បែក និងកន្ទួលក្រហម',
            'CAT-EENT' => 'រលាកភ្នែក, ភ្នែកក្រហម, តឹងច្រមុះ និងរលាកត្រចៀក',
            'CAT-PARA' => 'ព្រូនពោះវៀន និងសត្វល្អិតក្នុងពោះវៀន',
        ];

        $code = $this->category?->code;
        return $map[$code] ?? ($this->category?->name ?? '-');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Build portable SQL subquery expression & bindings for usable (active, unexpired) stock per medicine.
     *
     * @return array{availSub: string, effMinExpr: string, physSub: string, today: string, defaultMin: int}
     */
    public static function stockSqlExpressions(?int $warehouseId = null): array
    {
        $today = Carbon::today()->toDateString();
        $defaultMin = Setting::getInt('low_stock_threshold', 20);
        $whClause = $warehouseId ? ' AND mb.warehouse_id = ?' : '';
        $expCond = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'sqlite'
            ? 'date(mb.expiration_date) > ?'
            : 'mb.expiration_date > ?';

        $availSub = "COALESCE((SELECT SUM(mb.remaining_quantity) FROM medicine_batches mb WHERE mb.medicine_id = medicines.id AND mb.status = 'active' AND mb.remaining_quantity > 0 AND {$expCond}{$whClause}), 0)";
        $physSub = "COALESCE((SELECT SUM(mb.remaining_quantity) FROM medicine_batches mb WHERE mb.medicine_id = medicines.id AND mb.remaining_quantity > 0{$whClause}), 0)";
        $effMinExpr = "(CASE WHEN medicines.min_stock_level > 0 THEN medicines.min_stock_level ELSE ? END)";

        return [
            'availSub'   => $availSub,
            'physSub'    => $physSub,
            'effMinExpr' => $effMinExpr,
            'today'      => $today,
            'defaultMin' => $defaultMin,
        ];
    }

    /**
     * Filter medicines in SQL by stock_status ('in_stock', 'low_stock', 'out_of_stock')
     * using usable available_stock rules matching getStockStatusAttribute().
     */
    public function scopeFilterByStockStatus($query, string $targetStatus, ?int $warehouseId = null)
    {
        $expr = self::stockSqlExpressions($warehouseId);
        $availBindings = $warehouseId ? [$expr['today'], $warehouseId] : [$expr['today']];

        return match ($targetStatus) {
            'out_of_stock' => $query->whereRaw("{$expr['availSub']} <= 0", $availBindings),
            'low_stock'    => $query->whereRaw(
                "{$expr['availSub']} > 0 AND {$expr['availSub']} <= {$expr['effMinExpr']}",
                [...$availBindings, ...$availBindings, $expr['defaultMin']]
            ),
            'in_stock'     => $query->whereRaw(
                "{$expr['availSub']} > {$expr['effMinExpr']}",
                [...$availBindings, $expr['defaultMin']]
            ),
            default        => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Find active medicines with similar name or generic_name to help reduce LASA confusion.
     */
    public function similarMedicines()
    {
        $firstToken = trim(strtok((string) $this->name, ' ') ?: '');
        $genericToken = trim(strtok((string) ($this->generic_name ?? ''), ' ') ?: '');

        if (strlen($firstToken) < 3 && strlen($genericToken) < 3) {
            return collect();
        }

        return self::where('id', '!=', $this->id)
            ->active()
            ->where(function ($q) use ($firstToken, $genericToken) {
                if (strlen($firstToken) >= 3) {
                    $q->where('name', 'like', "%{$firstToken}%")
                      ->orWhere('generic_name', 'like', "%{$firstToken}%");
                }
                if (strlen($genericToken) >= 3) {
                    $q->orWhere('name', 'like', "%{$genericToken}%")
                      ->orWhere('generic_name', 'like', "%{$genericToken}%");
                }
            })
            ->limit(8)
            ->get();
    }
}
