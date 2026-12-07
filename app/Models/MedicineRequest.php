<?php

namespace App\Models;

use App\Models\Concerns\GeneratesSequentialNumber;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicineRequest extends Model
{
    use HasFactory, GeneratesSequentialNumber;

    protected $fillable = [
        'request_number',
        'request_type',
        'period_label',
        'request_date',
        'needed_by_date',
        'warehouse_id',
        'department_name',
        'priority',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
        'phd_permission_status',
        'phd_permission_date',
        'phd_permission_reference',
        'notes',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'request_date'        => 'date',
            'needed_by_date'      => 'date',
            'approved_at'         => 'datetime',
            'phd_permission_date' => 'date',
        ];
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(MedicineRequestItem::class, 'medicine_request_id');
    }

    public static function generateNumber(int $offset = 0): string
    {
        return self::generateNextDocumentNumber('request_number', 'REQ', $offset);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->request_type) {
            'quarterly' => 'សំណើប្រចាំត្រីមាស (Quarterly Request)',
            'additional_shortage' => 'សំណើបន្ថែមពេលខ្វះស្តុក (Additional / Shortage)',
            default => $this->request_type,
        };
    }

    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'draft' => [
                'text' => 'សេចក្តីព្រាង (Draft)',
                'class' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            ],
            'submitted' => [
                'text' => 'រង់ចាំអនុម័ត (Submitted)',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400 dark:border-amber-800',
            ],
            'approved' => [
                'text' => 'បានអនុម័ត (Approved)',
                'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400 dark:border-emerald-800',
            ],
            'fulfilled' => [
                'text' => 'បានបំពេញរួច (Fulfilled)',
                'class' => 'bg-blue-100 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-400 dark:border-blue-800',
            ],
            'rejected' => [
                'text' => 'បានបដិសេធ (Rejected)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400 dark:border-rose-800',
            ],
            default => [
                'text' => $this->status,
                'class' => 'bg-slate-100 text-slate-700 border-slate-200',
            ],
        };
    }

    public function getPriorityBadgeAttribute(): array
    {
        return match ($this->priority) {
            'urgent' => [
                'text' => 'បន្ទាន់ខ្លាំង (Urgent)',
                'class' => 'bg-rose-100 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-400',
            ],
            'high' => [
                'text' => 'អាទិភាពខ្ពស់ (High)',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400',
            ],
            default => [
                'text' => 'ធម្មតា (Normal)',
                'class' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
            ],
        };
    }

    public function getPhdStatusBadgeAttribute(): array
    {
        return match ($this->phd_permission_status ?? 'not_recorded') {
            'granted' => [
                'text' => 'បានទទួលការអនុញ្ញាតពីប្រធានមន្ទីរសុខាភិបាលខេត្ត',
                'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-400',
            ],
            'pending_phd' => [
                'text' => 'កំពុងស្នើសុំការអនុញ្ញាតពីប្រធានមន្ទីរសុខាភិបាលខេត្ត',
                'class' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/60 dark:text-amber-400',
            ],
            default => [
                'text' => 'មិនទាន់កត់ត្រាការអនុញ្ញាត PHD',
                'class' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-400',
            ],
        };
    }
}
