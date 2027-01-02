<?php

namespace App\Services\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Filters come from links and bookmarks, so unknown values are ignored instead of
 * failing validation.
 */
trait ReadsReportFilters
{
    private function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param  array<string, string>  $options
     */
    private function option(Request $request, string $key, array $options): string
    {
        $value = $this->text($request, $key);

        return array_key_exists($value, $options) ? $value : '';
    }

    private function date(Request $request, string $key): string
    {
        $value = $this->text($request, $key);

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)?->format('Y-m-d') === $value ? $value : '';
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Dates are picked in local time but stored in UTC.
     */
    private function whereLocalDateBetween(Builder $query, string $column, string $from, string $to): void
    {
        $timezone = config('app.local_timezone');

        if ($from !== '') {
            $query->where($column, '>=', Carbon::parse($from, $timezone)->startOfDay()->utc());
        }

        if ($to !== '') {
            $query->where($column, '<=', Carbon::parse($to, $timezone)->endOfDay()->utc());
        }
    }
}
