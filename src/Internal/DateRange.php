<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Internal;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * An inclusive range of calendar dates (both ends at midnight).
 *
 * @internal Not part of the public API; may change without notice.
 */
final readonly class DateRange
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
    }

    public function contains(DateTimeInterface|string $date): bool
    {
        $day = Dates::parse($date);

        // Compare calendar dates, not instants, so timezones never shift a
        // boundary date in or out of the range.
        $key = $day->format('Y-m-d');

        return $key >= $this->start->format('Y-m-d') && $key <= $this->end->format('Y-m-d');
    }
}
