<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'logo',
        'contact_person',
        'phone',
        'email',
        'address',
        'description',
        'status',
    ];

    protected static function booted(): void
    {
        static::saving(function (Supplier $supplier) {
            $supplier->name_key = self::normalizeName((string) $supplier->name);
        });
    }

    public static function normalizeName(string $name): string
    {
        $trimmed = trim($name);
        $collapsed = preg_replace('/\s+/u', ' ', $trimmed) ?? preg_replace('/\s+/', ' ', $trimmed);

        return mb_strtolower(trim($collapsed ?? $trimmed), 'UTF-8');
    }

    public static function nameExists(string $name, ?int $ignoreId = null): bool
    {
        $query = static::query()->where('name_key', self::normalizeName($name));

        if ($ignoreId !== null) {
            $query->where('id', '<>', $ignoreId);
        }

        return $query->exists();
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/' . $this->logo) : null;
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/u', trim($this->name)) ?: [];
        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }
        return mb_strtoupper(mb_substr(trim($this->name), 0, 2));
    }

    public function receivings()
    {
        return $this->hasMany(StockReceiving::class, 'supplier_id');
    }

    public function batches()
    {
        return $this->hasMany(MedicineBatch::class, 'supplier_id');
    }

    public function medicines()
    {
        return $this->hasMany(Medicine::class, 'manufacturer_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
