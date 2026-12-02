<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkLog extends Model
{
    protected $fillable = ['task_id', 'staff_id', 'work_date', 'hours_spent', 'notes'];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'hours_spent' => 'decimal:2'];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }
}
