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
}
