<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidDate;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidStartMonth;
use NoorInfotech\IndiaFiscalCalendar\Internal\DateRange;
use NoorInfotech\IndiaFiscalCalendar\Internal\Dates;

/**
 * A school/college academic year with a configurable start month.
 *
 * Defaults to April (the common Indian school session, April–March);
 * pass start month 6 for June–May sessions, or any month 1–12.
 * Immutable value object.
 */
final readonly class AcademicYear
{
    private DateRange $range;

    private function __construct(
        private int $startYear,
        private int $startMonth,
        private DateTimeZone $timezone,
    ) {
        if ($startMonth < 1 || $startMonth > 12) {
            throw new InvalidStartMonth("Start month must be between 1 and 12, got {$startMonth}.");
        }

        Dates::assertStartYear($startYear);

        $this->range = new DateRange(
            Dates::make($startYear, $startMonth, 1, $timezone),
            Dates::firstOfMonthOffset($startYear, $startMonth, 12, $timezone)->modify('-1 day'),
        );
    }

    /** The academic year containing $date, for sessions starting in $startMonth (default April). */
    public static function fromDate(DateTimeInterface|string $date, int $startMonth = 4): self
    {
        if ($startMonth < 1 || $startMonth > 12) {
            throw new InvalidStartMonth("Start month must be between 1 and 12, got {$startMonth}.");
        }

        $day = Dates::parse($date);
        $year = (int) $day->format('Y');
        $month = (int) $day->format('n');

        return new self($month >= $startMonth ? $year : $year - 1, $startMonth, $day->getTimezone());
    }

    /** The academic year starting in $startMonth of $startYear (default April). */
    public static function fromStartYear(int $startYear, int $startMonth = 4, ?DateTimeZone $timezone = null): self
    {
        return new self($startYear, $startMonth, $timezone ?? new DateTimeZone(date_default_timezone_get()));
    }

    /** The academic year containing today, for sessions starting in $startMonth (default April). */
    public static function current(int $startMonth = 4, ?DateTimeZone $timezone = null): self
    {
        return self::fromDate(new DateTimeImmutable('today', $timezone), $startMonth);
    }

    public function startYear(): int
    {
        return $this->startYear;
    }

    /** Calendar year in which the session ends; same as startYear() for January-start sessions. */
    public function endYear(): int
    {
        return $this->startMonth === 1 ? $this->startYear : $this->startYear + 1;
    }

    public function startMonth(): int
    {
        return $this->startMonth;
    }

    /** "2026-27"; for a January-start session, just "2026". */
    public function label(): string
    {
        return $this->startMonth === 1
            ? (string) $this->startYear
            : $this->startYear . '-' . Dates::twoDigitYear($this->endYear());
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
     * Month number within the academic year: start month = 1 … 12.
     *
     * @throws InvalidDate if $date is outside this academic year.
     */
    public function monthIndex(DateTimeInterface|string $date): int
    {
        $day = Dates::parse($date);

        if (!$this->contains($day)) {
            throw new InvalidDate($day->format('Y-m-d') . " is not in academic year {$this->label()}.");
        }

        $month = (int) $day->format('n');

        return (($month - $this->startMonth + 12) % 12) + 1;
    }

    public function next(): self
    {
        return new self($this->startYear + 1, $this->startMonth, $this->timezone);
    }

    public function previous(): self
    {
        return new self($this->startYear - 1, $this->startMonth, $this->timezone);
    }

    public function equals(self $other): bool
    {
        return $this->startYear === $other->startYear && $this->startMonth === $other->startMonth;
    }

    public function __toString(): string
    {
        return $this->label();
    }
}
