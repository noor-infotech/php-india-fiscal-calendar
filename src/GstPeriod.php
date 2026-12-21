<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NoorInfotech\IndiaFiscalCalendar\Internal\DateRange;
use NoorInfotech\IndiaFiscalCalendar\Internal\Dates;

/**
 * A GST return period: either one calendar month (monthly filers) or one
 * financial-year quarter (QRMP quarterly filers).
 *
 * Immutable value object. This class only identifies the period — it does
 * not know filing due dates, return types or eligibility, and is not tax
 * advice. Always confirm due dates and requirements on the GST portal.
 */
final readonly class GstPeriod
{
    private DateRange $range;
    private int $monthCount;

    private function __construct(
        private bool $quarterly,
        private int $startCalendarYear,
        private int $startMonth,
        private DateTimeZone $timezone,
    ) {
        Dates::assertStartYear(FinancialYear::fromDate(
            Dates::make($startCalendarYear, $startMonth, 1, $timezone),
        )->startYear());

        $this->monthCount = $quarterly ? 3 : 1;
        [$endYear, $endMonth] = self::monthOffset($startCalendarYear, $startMonth, $this->monthCount - 1);
        $this->range = new DateRange(
            Dates::make($startCalendarYear, $startMonth, 1, $timezone),
            Dates::lastDayOfMonth($endYear, $endMonth, $timezone),
        );
    }

    /** The monthly period containing $date, e.g. any day in April 2026 gives "Apr 2026". */
    public static function monthly(DateTimeInterface|string $date): self
    {
        $day = Dates::parse($date);

        return new self(false, (int) $day->format('Y'), (int) $day->format('n'), $day->getTimezone());
    }

    /**
     * The quarterly (QRMP) period containing $date: Apr–Jun, Jul–Sep,
     * Oct–Dec or Jan–Mar, aligned with financial-year quarters.
     */
    public static function quarterly(DateTimeInterface|string $date): self
    {
        $quarter = Quarter::fromDate($date);
        $start = $quarter->startDate();

        return new self(true, (int) $start->format('Y'), (int) $start->format('n'), $start->getTimezone());
    }

    /** Monthly period for $date; alias of monthly() for callers who think in "period for date". */
    public static function fromDate(DateTimeInterface|string $date): self
    {
        return self::monthly($date);
    }

    public function isMonthly(): bool
    {
        return !$this->quarterly;
    }

    public function isQuarterly(): bool
    {
        return $this->quarterly;
    }

    /**
     * Period code.
     *
     * Monthly: "MMYYYY" as used by the GST portal, e.g. April 2026 is
     * "042026". Quarterly: the three monthly codes joined, e.g.
     * "042026-062026" — a library convenience, not a portal code.
     */
    public function code(): string
    {
        $codes = array_map(
            static fn (string $key): string => substr($key, 5, 2) . substr($key, 0, 4),
            $this->months(),
        );

        return $this->quarterly ? $codes[0] . '-' . $codes[2] : $codes[0];
    }

    /** Monthly: "Apr 2026". Quarterly: "Apr–Jun 2026 (Q1 FY2026-27)". */
    public function label(): string
    {
        if (!$this->quarterly) {
            return Dates::monthLabel($this->startCalendarYear, $this->startMonth);
        }

        [$endYear, $endMonth] = self::monthOffset($this->startCalendarYear, $this->startMonth, 2);
        $start = Dates::make($this->startCalendarYear, $this->startMonth, 1, $this->timezone);
        $end = Dates::make($endYear, $endMonth, 1, $this->timezone);

        // "Apr–Jun 2026", or "Dec 2026–Feb 2027" style if years ever differ
        // (they cannot for FY-aligned quarters, but keep the label honest).
        $span = $start->format('Y') === $end->format('Y')
            ? $start->format('M') . '–' . $end->format('M Y')
            : $start->format('M Y') . '–' . $end->format('M Y');

        return "{$span} ({$this->quarter()->label()})";
    }

    public function startDate(): DateTimeImmutable
    {
        return $this->range->start;
    }

    public function endDate(): DateTimeImmutable
    {
        return $this->range->end;
    }

    /** @return list<string> The period's months as "YYYY-MM", in order (1 monthly, 3 quarterly). */
    public function months(): array
    {
        return Dates::monthKeys($this->startCalendarYear, $this->startMonth, $this->monthCount);
    }

    /** The financial year this period belongs to. */
    public function financialYear(): FinancialYear
    {
        return FinancialYear::fromDate($this->range->start);
    }

    /** The financial-year quarter this period belongs to (for quarterly periods, the period itself). */
    public function quarter(): Quarter
    {
        return Quarter::fromDate($this->range->start);
    }

    public function contains(DateTimeInterface|string $date): bool
    {
        return $this->range->contains($date);
    }

    /** The following period of the same kind (next month, or next quarter). */
    public function next(): self
    {
        [$year, $month] = self::monthOffset($this->startCalendarYear, $this->startMonth, $this->monthCount);

        return new self($this->quarterly, $year, $month, $this->timezone);
    }

    /** The preceding period of the same kind. */
    public function previous(): self
    {
        [$year, $month] = self::monthOffset($this->startCalendarYear, $this->startMonth, -$this->monthCount);

        return new self($this->quarterly, $year, $month, $this->timezone);
    }

    public function equals(self $other): bool
    {
        return $this->quarterly === $other->quarterly
            && $this->startCalendarYear === $other->startCalendarYear
            && $this->startMonth === $other->startMonth;
    }

    public function __toString(): string
    {
        return $this->label();
    }

    /** @return array{int, int} (year, month) $offset months after ($year, $month). */
    private static function monthOffset(int $year, int $month, int $offset): array
    {
        $total = ($year * 12) + ($month - 1) + $offset;

        return [intdiv($total, 12), ($total % 12) + 1];
    }
}
