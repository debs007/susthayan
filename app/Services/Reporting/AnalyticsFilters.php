<?php

namespace App\Services\Reporting;

use App\Support\DateRange;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The filters every analytics section shares: a calendar range, one store
 * (or all - head office and franchises alike) and a sales channel.
 */
final class AnalyticsFilters
{
    public const array CHANNELS = ['delivery' => 'Home delivery', 'pickup' => 'Store pickup', 'pos' => 'Walk-in (POS)'];

    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?int $franchiseId = null,
        public readonly ?string $channel = null,
    ) {}

    /** Defaults to the last 30 days, all stores, all channels. */
    public static function fromRequest(Request $request): self
    {
        [$from, $to] = DateRange::fromRequest($request);
        $to = ($to ? CarbonImmutable::instance($to) : CarbonImmutable::today())->endOfDay();
        $from = ($from ? CarbonImmutable::instance($from) : $to->subDays(29))->startOfDay();

        // Keep it to two years so a stray date can't scan the whole table.
        if ($from->lt($to->subYears(2))) {
            $from = $to->subYears(2)->startOfDay();
        }

        $channel = $request->query('channel');

        return new self(
            from: $from,
            to: $to,
            franchiseId: $request->filled('franchise_id') ? $request->integer('franchise_id') : null,
            channel: is_string($channel) && array_key_exists($channel, self::CHANNELS) ? $channel : null,
        );
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    /** The same-length window immediately before, for "vs previous period". */
    public function previous(): self
    {
        $days = $this->days();

        return new self(
            from: $this->from->subDays($days),
            to: $this->from->subSecond(),
            franchiseId: $this->franchiseId,
            channel: $this->channel,
        );
    }

    /** Query-string form, for links and downloads that keep the current filters. */
    public function query(): array
    {
        return array_filter([
            'from' => $this->from->toDateString(),
            'to' => $this->to->toDateString(),
            'franchise_id' => $this->franchiseId,
            'channel' => $this->channel,
        ], fn ($v) => $v !== null);
    }
}
