<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Supplier $supplier): void {
            $supplier->name_key = self::nameKey((string) $supplier->name);
        });
    }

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

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public static function nameKey(string $name): string
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($name));

        return hash('sha256', mb_strtolower(is_string($normalized) ? $normalized : trim($name), 'UTF-8'));
    }

    public static function nameExists(string $name, ?int $exceptId = null): bool
    {
        return static::where('name_key', self::nameKey($name))
            ->when($exceptId !== null, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();
    }
}
