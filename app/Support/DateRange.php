<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

/**
 * The calendar filter every list uses: ?from=YYYY-MM-DD&to=YYYY-MM-DD.
 * A prefix (e.g. "po_") lets two independent filters live on one page.
 * Bad input is ignored rather than erroring, and a reversed range is
 * swapped, so a typo never turns into a 500 or an empty list by accident.
 */
final class DateRange
{
    /** @return array{0: ?Carbon, 1: ?Carbon} */
    public static function fromRequest(Request $request, string $prefix = ''): array
    {
        $from = self::parse($request->query($prefix.'from'));
        $to = self::parse($request->query($prefix.'to'));

        if ($from && $to && $from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    /** Filters $column (a date or datetime) to the requested range, inclusive on both ends. */
    public static function apply($query, Request $request, string $column, string $prefix = '')
    {
        [$from, $to] = self::fromRequest($request, $prefix);

        return $query
            ->when($from, fn ($q) => $q->whereDate($column, '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate($column, '<=', $to->toDateString()));
    }

    /** For records that span a period (e.g. settlements): keeps any whose period overlaps the range. */
    public static function applyOverlap($query, Request $request, string $startColumn, string $endColumn, string $prefix = '')
    {
        [$from, $to] = self::fromRequest($request, $prefix);

        return $query
            ->when($from, fn ($q) => $q->whereDate($endColumn, '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->whereDate($startColumn, '<=', $to->toDateString()));
    }

    private static function parse(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
