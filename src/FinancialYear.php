<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidDate;
use NoorInfotech\IndiaFiscalCalendar\Internal\DateRange;
use NoorInfotech\IndiaFiscalCalendar\Internal\Dates;

/**
 * An Indian financial year: 1 April to 31 March.
 *
 * Immutable value object. Dates may be given as DateTimeInterface or as an
 * ISO date string ("2026-04-01"); ambiguous or impossible dates are
 * rejected rather than guessed.
 *
 * This is a date helper only — it knows nothing about tax rates, filing
 * due dates or eligibility, and is not tax advice.
 */
final readonly class FinancialYear
{
    private DateRange $range;

    private function __construct(
        private int $startYear,
        private DateTimeZone $timezone,
    ) {
        Dates::assertStartYear($startYear);
        $this->range = new DateRange(
            Dates::make($startYear, 4, 1, $timezone),
            Dates::make($startYear + 1, 3, 31, $timezone),
        );
    }

    /** The financial year containing $date, e.g. 2026-04-01 and 2027-03-31 are both FY2026-27. */
    public static function fromDate(DateTimeInterface|string $date): self
    {
        $day = Dates::parse($date);
        $year = (int) $day->format('Y');
        $month = (int) $day->format('n');

        return new self($month >= 4 ? $year : $year - 1, $day->getTimezone());
    }

    /** The financial year starting 1 April of $startYear, e.g. fromStartYear(2026) is FY2026-27. */
    public static function fromStartYear(int $startYear, ?DateTimeZone $timezone = null): self
    {
        return new self($startYear, $timezone ?? new DateTimeZone(date_default_timezone_get()));
    }

    /** The financial year containing today (in $timezone, default: PHP's default timezone). */
    public static function current(?DateTimeZone $timezone = null): self
    {
        return self::fromDate(new DateTimeImmutable('today', $timezone));
    }

    public function startYear(): int
    {
        return $this->startYear;
    }

    public function endYear(): int
    {
        return $this->startYear + 1;
    }

    /** "2026-27" */
    public function label(): string
    {
        return $this->startYear . '-' . Dates::twoDigitYear($this->endYear());
    }

    /** "FY26-27" */
    public function shortLabel(): string
    {
        return 'FY' . Dates::twoDigitYear($this->startYear) . '-' . Dates::twoDigitYear($this->endYear());
    }

    /** "FY 2026-27" */
    public function longLabel(): string
    {
        return 'FY ' . $this->label();
    }

    /**
     * Assessment year label, "2027-28" for FY2026-27.
     *
     * Income earned in a financial year is assessed in the following
     * assessment year, so AY is always FY + 1.
     */
    public function assessmentYear(): string
    {
        return $this->endYear() . '-' . Dates::twoDigitYear($this->endYear() + 1);
    }

    /** "AY 2027-28" */
    public function assessmentYearLabel(): string
    {
        return 'AY ' . $this->assessmentYear();
    }

    /** Segment commonly embedded in invoice numbers, e.g. "INV/26-27/001". */
    public function invoiceSegment(): string
    {
        return Dates::twoDigitYear($this->startYear) . '-' . Dates::twoDigitYear($this->endYear());
    }

    public function startDate(): DateTimeImmutable
    {
        return $this->range->start;
    }

    public function endDate(): DateTimeImmutable
    {
        return $this->range->end;
    }

    public function contains(DateTimeInterface|string $date): bool
    {
        return $this->range->contains($date);
    }

    /**
     * Month number within the financial year: April = 1 … March = 12.
     *
     * @throws InvalidDate if $date is outside this financial year.
     */
    public function monthIndex(DateTimeInterface|string $date): int
    {
        $day = Dates::parse($date);

        if (!$this->contains($day)) {
            throw new InvalidDate($day->format('Y-m-d') . " is not in {$this->longLabel()}.");
        }

        $month = (int) $day->format('n');

        return $month >= 4 ? $month - 3 : $month + 9;
    }

    /** Quarter $number (1–4) of this financial year: Q1 Apr–Jun, Q2 Jul–Sep, Q3 Oct–Dec, Q4 Jan–Mar. */
    public function quarter(int $number): Quarter
    {
        return Quarter::fromFinancialYear($this, $number);
    }

    /**
     * The quarter containing $date.
     *
     * @throws InvalidDate if $date is outside this financial year.
     */
    public function quarterFor(DateTimeInterface|string $date): Quarter
    {
        return $this->quarter(intdiv($this->monthIndex($date) - 1, 3) + 1);
    }

    /** @return list<Quarter> All four quarters, Q1 first. */
    public function quarters(): array
    {
        return [$this->quarter(1), $this->quarter(2), $this->quarter(3), $this->quarter(4)];
    }

    public function next(): self
    {
        return new self($this->startYear + 1, $this->timezone);
    }

    public function previous(): self
    {
        return new self($this->startYear - 1, $this->timezone);
    }

    public function equals(self $other): bool
    {
        return $this->startYear === $other->startYear;
    }

    public function __toString(): string
    {
        return $this->label();
    }
}
