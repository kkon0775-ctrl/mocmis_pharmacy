<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleAccessRequest extends Model
{
    protected $fillable = [
        'user_id', 'module_key', 'permission_id', 'status',
        'reviewed_by', 'reviewed_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function permission() { return $this->belongsTo(Permission::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
