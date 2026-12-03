<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskActivityLog extends Model
{
    private const LABELS = [
        'submitted' => 'Pengajuan masuk',
        'admin_assigned' => 'Ditugaskan Admin',
        'staff_accepted' => 'Diterima Staff',
        'work_started' => 'Mulai dikerjakan',
        'daily_update' => 'Update harian Staff',
        'auto_progress' => 'Progres otomatis',
        'review_requested' => 'Diajukan untuk peninjauan',
        'completed' => 'Selesai',
    ];

    protected $fillable = ['task_id', 'actor_id', 'type', 'message', 'happened_at'];

    protected function casts(): array
    {
        return ['happened_at' => 'datetime'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function getLabelAttribute(): string
    {
        return self::LABELS[$this->type] ?? 'Aktivitas tugas';
    }
}
