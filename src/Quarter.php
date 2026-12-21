<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidQuarter;
use NoorInfotech\IndiaFiscalCalendar\Internal\DateRange;
use NoorInfotech\IndiaFiscalCalendar\Internal\Dates;

/**
 * One quarter of an Indian financial year:
 * Q1 Apr–Jun, Q2 Jul–Sep, Q3 Oct–Dec, Q4 Jan–Mar.
 *
 * Immutable value object.
 */
final readonly class Quarter
{
    private DateRange $range;
    private int $startMonth;
    private int $startCalendarYear;

    private function __construct(
        private FinancialYear $financialYear,
        private int $number,
    ) {
        if ($number < 1 || $number > 4) {
            throw new InvalidQuarter("Quarter number must be between 1 and 4, got {$number}.");
        }

        // Q1 starts in April of the FY start year; Q4 in January of the next.
        $offset = ($number - 1) * 3;
        $total = ($financialYear->startYear() * 12) + 3 + $offset;
        $this->startCalendarYear = intdiv($total, 12);
        $this->startMonth = ($total % 12) + 1;

        $timezone = $financialYear->startDate()->getTimezone();
        $this->range = new DateRange(
            Dates::make($this->startCalendarYear, $this->startMonth, 1, $timezone),
            Dates::lastDayOfMonth(
                ...self::monthOffset($this->startCalendarYear, $this->startMonth, 2),
                timezone: $timezone,
            ),
        );
    }

    public static function fromFinancialYear(FinancialYear $financialYear, int $number): self
    {
        return new self($financialYear, $number);
    }

    /** The quarter containing $date. */
    public static function fromDate(DateTimeInterface|string $date): self
    {
        return FinancialYear::fromDate($date)->quarterFor($date);
    }

    public function number(): int
    {
        return $this->number;
    }

    public function financialYear(): FinancialYear
    {
        return $this->financialYear;
    }

    /** "Q1 FY2026-27" */
    public function label(): string
    {
        return "Q{$this->number} FY{$this->financialYear->label()}";
    }

    /** "Q1 FY26-27" */
    public function shortLabel(): string
    {
        return "Q{$this->number} {$this->financialYear->shortLabel()}";
    }

    public function startDate(): DateTimeImmutable
    {
        return $this->range->start;
    }

    public function endDate(): DateTimeImmutable
    {
        return $this->range->end;
    }

    /** @return list<string> The quarter's months as "YYYY-MM", in order. */
    public function months(): array
    {
        return Dates::monthKeys($this->startCalendarYear, $this->startMonth, 3);
    }

    /** @return list<string> The quarter's months as "Apr 2026" style labels, in order. */
    public function monthLabels(): array
    {
        return array_map(
            static fn (string $key): string => Dates::monthLabel((int) substr($key, 0, 4), (int) substr($key, 5, 2)),
            $this->months(),
        );
    }

    public function contains(DateTimeInterface|string $date): bool
    {
        return $this->range->contains($date);
    }

    /** The following quarter, crossing into the next financial year after Q4. */
    public function next(): self
    {
        return $this->number < 4
            ? new self($this->financialYear, $this->number + 1)
            : new self($this->financialYear->next(), 1);
    }

    /** The preceding quarter, crossing into the previous financial year before Q1. */
    public function previous(): self
    {
        return $this->number > 1
            ? new self($this->financialYear, $this->number - 1)
            : new self($this->financialYear->previous(), 4);
    }

    public function equals(self $other): bool
    {
        return $this->number === $other->number && $this->financialYear->equals($other->financialYear);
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
