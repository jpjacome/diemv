<?php

namespace App\Filament\Widgets\Concerns;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Rows per day in Quito time (the database is in UTC), oldest first, days without rows as 0.
 */
trait CountsPerDay
{
    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return array<string, int> «2026-12-15» => count
     */
    protected static function countsPerDay(Builder $query, int $days): array
    {
        $start = now(Setting::TIMEZONE)->startOfDay()->subDays($days - 1);

        $counts = $query->where('created_at', '>=', $start->clone()->utc())
            ->pluck('created_at')
            ->countBy(fn (Carbon $createdAt): string => $createdAt->clone()->timezone(Setting::TIMEZONE)->toDateString());

        return collect(range(0, $days - 1))
            ->mapWithKeys(fn (int $offset): array => [$key = $start->clone()->addDays($offset)->toDateString() => $counts[$key] ?? 0])
            ->all();
    }
}
