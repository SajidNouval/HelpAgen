<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ClassificationEstimate extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'classification';

    protected $keyType = 'string';

    protected $fillable = ['classification', 'hours'];

    protected function casts(): array
    {
        return ['hours' => 'decimal:2'];
    }

    /** @return array<string, float> */
    public static function hoursMap(): array
    {
        return Cache::remember('classification_estimates.hours', now()->addHour(), static function (): array {
            $saved = static::query()->pluck('hours', 'classification');

            return [
                'minor' => (float) ($saved['minor'] ?? 80),
                'standar' => (float) ($saved['standar'] ?? 160),
                'besar' => (float) ($saved['besar'] ?? 240),
            ];
        });
    }
}
