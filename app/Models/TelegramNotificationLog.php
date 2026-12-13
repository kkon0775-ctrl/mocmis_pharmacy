<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramNotificationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'notification_type',
        'medicine_id',
        'batch_id',
        'related_transaction_type',
        'related_transaction_id',
        'expiry_interval',
        'idempotency_key',
        'message',
        'status',
        'claim_token',
        'claimed_at',
        'attempt_count',
        'error_category',
        'telegram_response_status',
        'sent_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'expiry_interval' => 'integer',
            'claimed_at' => 'datetime',
            'attempt_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batch()
    {
        return $this->belongsTo(MedicineBatch::class, 'batch_id');
    }
}
