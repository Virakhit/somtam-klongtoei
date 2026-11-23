<?php

namespace App\Services\Reports;

use Carbon\CarbonImmutable;

final readonly class SalesReportPeriod
{
    public const TIMEZONE = 'Asia/Bangkok';

    public CarbonImmutable $start;

    public CarbonImmutable $end;

    public function __construct(string $from, string $to)
    {
        $this->start = CarbonImmutable::parse($from, self::TIMEZONE)->startOfDay();
        $this->end = CarbonImmutable::parse($to, self::TIMEZONE)->startOfDay();
    }

    /** @return array{from: string, to: string} */
    public function query(): array
    {
        return ['from' => $this->start->toDateString(), 'to' => $this->end->toDateString()];
    }

    public function startUtc(): CarbonImmutable
    {
        return $this->start->utc();
    }

    public function endExclusiveUtc(): CarbonImmutable
    {
        return $this->end->addDay()->utc();
    }
}
