<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'daily_effective_hours', 'category_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'daily_effective_hours' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (User $user): void {
            if ($user->role === 'staff' && $user->category_id !== null) {
                $user->categories()->syncWithoutDetaching([(int) $user->category_id]);
            }
        });

        static::updated(function (User $user): void {
            if ($user->role === 'staff' && $user->wasChanged('category_id')) {
                $user->categories()->sync($user->category_id === null ? [] : [(int) $user->category_id]);
            }
        });
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    public function customerProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'customer_id');
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'staff_id');
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class, 'staff_id');
    }
}
