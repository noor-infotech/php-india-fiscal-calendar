<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Internal;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidDate;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidYear;

/**
 * Shared date parsing and calendar arithmetic.
 *
 * @internal Not part of the public API; may change without notice.
 */
final class Dates
{
    public const MIN_YEAR = 1900;
    public const MAX_START_YEAR = 9998;

    /**
     * Normalise caller input to a DateTimeImmutable at midnight.
     *
     * Strings must be ISO dates ("2026-04-01"); anything else — including
     * impossible dates like "2026-02-30" that PHP would silently roll over
     * into March — is rejected. Ambiguous formats such as "01/04/2026"
     * are rejected on purpose: is that 1 April or 4 January?
     */
    public static function parse(DateTimeInterface|string $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($date)->setTime(0, 0);
        }

        $date = trim($date);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new InvalidDate("Date must be an ISO date string (YYYY-MM-DD), got \"{$date}\".");
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        if ($parsed === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidDate("\"{$date}\" is not a real calendar date.");
        }

        return $parsed;
    }

    public static function make(int $year, int $month, int $day, ?DateTimeZone $timezone = null): DateTimeImmutable
    {
        return new DateTimeImmutable(
            sprintf('%04d-%02d-%02d', $year, $month, $day),
            $timezone ?? new DateTimeZone(date_default_timezone_get()),
        );
    }

    /** First day of the month $months after ($year, $month); $months may be negative. */
    public static function firstOfMonthOffset(int $year, int $month, int $months, ?DateTimeZone $timezone = null): DateTimeImmutable
    {
        $total = ($year * 12) + ($month - 1) + $months;

        return self::make(intdiv($total, 12), ($total % 12) + 1, 1, $timezone);
    }

    public static function lastDayOfMonth(int $year, int $month, ?DateTimeZone $timezone = null): DateTimeImmutable
    {
        return self::firstOfMonthOffset($year, $month, 1, $timezone)->modify('-1 day');
    }

    /** @return list<string> Month keys "YYYY-MM" for $count months starting at ($year, $month). */
    public static function monthKeys(int $year, int $month, int $count): array
    {
        $keys = [];

        for ($i = 0; $i < $count; $i++) {
            $total = ($year * 12) + ($month - 1) + $i;
            $keys[] = sprintf('%04d-%02d', intdiv($total, 12), ($total % 12) + 1);
        }

        return $keys;
    }

    /** "Apr 2026" style label for a calendar month. */
    public static function monthLabel(int $year, int $month): string
    {
        return self::make($year, $month, 1)->format('M Y');
    }

    public static function assertStartYear(int $year): void
    {
        if ($year < self::MIN_YEAR || $year > self::MAX_START_YEAR) {
            throw new InvalidYear(
                'Start year must be between ' . self::MIN_YEAR . ' and ' . self::MAX_START_YEAR . ", got {$year}."
            );
        }
    }

    /** Two-digit year fragment, e.g. 2027 -> "27", 2100 -> "00". */
    public static function twoDigitYear(int $year): string
    {
        return str_pad((string) ($year % 100), 2, '0', STR_PAD_LEFT);
    }
}
