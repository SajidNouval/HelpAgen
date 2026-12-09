<?php

namespace App\Models;

use App\Services\WorkHourCalculator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_IN_REVIEW = 'in_review';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'project_id', 'category_id', 'module_id', 'module_document_id', 'staff_id', 'type', 'classification', 'title', 'description',
        'estimated_hours', 'actual_hours', 'remaining_hours', 'start_date', 'estimated_end_date', 'status', 'submission_token', 'priority',
        'requester_name', 'requester_email', 'requester_phone', 'requester_unit', 'request_kind', 'desired_completion_date',
        'background', 'current_condition', 'expected_change', 'unit_benefit', 'target_impact', 'urgent_reason',
    ];

    protected function casts(): array
    {
        return [
            'estimated_hours' => 'decimal:2',
            'actual_hours' => 'decimal:2',
            'remaining_hours' => 'decimal:2',
            'start_date' => 'date',
            'estimated_end_date' => 'date',
            'desired_completion_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Task $task): void {
            if ($task->status === self::STATUS_IN_PROGRESS && $task->remaining_hours !== null && (float) $task->remaining_hours <= 0) {
                $task->status = self::STATUS_IN_REVIEW;
            }

            if (! $task->isDirty(['classification', 'staff_id']) || ! $task->classification) {
                return;
            }

            $calculator = app(WorkHourCalculator::class);
            $estimatedHours = $calculator->hoursForClassification($task->classification);
            $classificationChanged = $task->isDirty('classification');
            $hasWorkLogs = $task->exists && $task->workLogs()->exists();

            if (! $task->exists || ! $hasWorkLogs) {
                $task->remaining_hours = $estimatedHours;
            } elseif ($classificationChanged) {
                $previousEstimate = (float) ($task->getOriginal('estimated_hours') ?: 0);
                $task->remaining_hours = max(
                    0,
                    (float) $task->remaining_hours + $estimatedHours - $previousEstimate,
                );
            }

            $task->estimated_hours = $estimatedHours;

            if (! $task->staff_id) {
                $task->start_date = null;
                $task->estimated_end_date = null;

                return;
            }

            if ($task->status === self::STATUS_COMPLETED) {
                return;
            }

            $staff = User::query()->where('role', 'staff')->findOrFail($task->staff_id);
            $schedule = $calculator->calculateSchedule(
                staff: $staff,
                classification: $task->classification,
                excludeTaskId: $task->exists ? $task->getKey() : null,
                taskHoursOverride: (float) ($task->remaining_hours ?? $estimatedHours),
            );

            $task->start_date = $schedule['start_date']->toDateString();
            $task->estimated_end_date = $schedule['estimated_end_date']->toDateString();
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function moduleDocument(): BelongsTo
    {
        return $this->belongsTo(ModuleDocument::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(TaskActivityLog::class)->orderBy('happened_at')->orderBy('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => $this->staff_id ? 'Diterima Staff' : 'Menunggu Admin',
            self::STATUS_IN_PROGRESS => 'Sedang dikerjakan',
            self::STATUS_IN_REVIEW => 'Sedang Diperiksa',
            self::STATUS_COMPLETED => 'Selesai',
            default => 'Status tidak diketahui',
        };
    }
}
