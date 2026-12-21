<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Tests;

use NoorInfotech\IndiaFiscalCalendar\AcademicYear;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidDate;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidStartMonth;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidYear;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AcademicYearTest extends TestCase
{
    public function testAprilStartByDefault(): void
    {
        $year = AcademicYear::fromDate('2026-12-19');

        self::assertSame(4, $year->startMonth());
        self::assertSame(2026, $year->startYear());
        self::assertSame(2027, $year->endYear());
        self::assertSame('2026-27', $year->label());
        self::assertSame('2026-04-01', $year->startDate()->format('Y-m-d'));
        self::assertSame('2027-03-31', $year->endDate()->format('Y-m-d'));
        self::assertSame(9, $year->monthIndex('2026-12-19'));
        self::assertSame('2026-27', (string) $year);
    }

    public function testAprilBoundary(): void
    {
        self::assertSame('2025-26', AcademicYear::fromDate('2026-03-31')->label());
        self::assertSame('2026-27', AcademicYear::fromDate('2026-04-01')->label());
    }

    public function testJuneStart(): void
    {
        $year = AcademicYear::fromDate('2026-12-19', startMonth: 6);

        self::assertSame(6, $year->startMonth());
        self::assertSame('2026-27', $year->label());
        self::assertSame('2026-06-01', $year->startDate()->format('Y-m-d'));
        self::assertSame('2027-05-31', $year->endDate()->format('Y-m-d'));
        self::assertSame(1, $year->monthIndex('2026-06-01'));
        self::assertSame(7, $year->monthIndex('2026-12-19'));
        self::assertSame(12, $year->monthIndex('2027-05-31'));
    }

    public function testJuneBoundary(): void
    {
        // 31 May 2026 is still the session that started June 2025.
        self::assertSame('2025-26', AcademicYear::fromDate('2026-05-31', 6)->label());
        self::assertSame('2026-27', AcademicYear::fromDate('2026-06-01', 6)->label());

        $year = AcademicYear::fromStartYear(2026, 6);
        self::assertTrue($year->contains('2027-05-31'));
        self::assertFalse($year->contains('2027-06-01'));
        self::assertFalse($year->contains('2026-05-31'));
    }

    public function testJanuaryStartIsCalendarYear(): void
    {
        $year = AcademicYear::fromDate('2026-12-19', startMonth: 1);

        self::assertSame('2026', $year->label());
        self::assertSame(2026, $year->endYear());
        self::assertSame('2026-01-01', $year->startDate()->format('Y-m-d'));
        self::assertSame('2026-12-31', $year->endDate()->format('Y-m-d'));
        self::assertSame(12, $year->monthIndex('2026-12-19'));
    }

    public function testLeapFebruaryInJuneSession(): void
    {
        $year = AcademicYear::fromDate('2024-02-29', startMonth: 6);

        self::assertSame('2023-24', $year->label());
        self::assertSame(9, $year->monthIndex('2024-02-29'));
        self::assertSame('2024-05-31', $year->endDate()->format('Y-m-d'));
    }

    public function testNextPreviousAndEquals(): void
    {
        $year = AcademicYear::fromStartYear(2026, 6);

        self::assertSame('2027-28', $year->next()->label());
        self::assertSame(6, $year->next()->startMonth());
        self::assertSame('2025-26', $year->previous()->label());
        self::assertTrue($year->next()->previous()->equals($year));
        self::assertFalse($year->equals(AcademicYear::fromStartYear(2026, 4)));
    }

    public function testMonthIndexRejectsOutsideDate(): void
    {
        $this->expectException(InvalidDate::class);
        AcademicYear::fromStartYear(2026, 6)->monthIndex('2027-06-01');
    }

    #[DataProvider('invalidStartMonthCases')]
    public function testInvalidStartMonthRejected(int $startMonth): void
    {
        $this->expectException(InvalidStartMonth::class);
        AcademicYear::fromDate('2026-12-19', $startMonth);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidStartMonthCases(): iterable
    {
        yield 'zero' => [0];
        yield 'thirteen' => [13];
        yield 'negative' => [-6];
    }

    public function testInvalidStartMonthRejectedFromStartYear(): void
    {
        $this->expectException(InvalidStartMonth::class);
        AcademicYear::fromStartYear(2026, 13);
    }

    public function testInvalidYearRejected(): void
    {
        $this->expectException(InvalidYear::class);
        AcademicYear::fromStartYear(1899);
    }

    public function testInvalidDateRejected(): void
    {
        $this->expectException(InvalidDate::class);
        AcademicYear::fromDate('19-12-2026');
    }
}
