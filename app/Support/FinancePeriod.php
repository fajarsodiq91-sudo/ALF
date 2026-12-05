<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The quick period filters shared by the finance list pages.
 */
class FinancePeriod
{
    public const OPTIONS = [
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'this_year' => 'This year',
        'all' => 'All time',
    ];

    public static function fromRequest(?string $value): string
    {
        return array_key_exists((string) $value, self::OPTIONS) ? $value : 'all';
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon} Inclusive start and end dates, or nulls for all time.
     */
    public static function range(string $period): array
    {
        return match ($period) {
            'this_month' => [now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => [now()->startOfYear(), now()->endOfYear()],
            default => [null, null],
        };
    }

    public static function contains(string $period, Carbon $date): bool
    {
        [$from, $to] = self::range($period);

        return $from === null || $date->between($from->copy()->startOfDay(), $to->copy()->endOfDay());
    }
}
