<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Tests;

use DateTimeImmutable;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidDate;
use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidYear;
use NoorInfotech\IndiaFiscalCalendar\FinancialYear;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FinancialYearTest extends TestCase
{
    public function testAprilFirstStartsNewFinancialYear(): void
    {
        $fy = FinancialYear::fromDate('2026-04-01');

        self::assertSame(2026, $fy->startYear());
        self::assertSame(2027, $fy->endYear());
        self::assertSame('2026-27', $fy->label());
        self::assertSame('FY26-27', $fy->shortLabel());
        self::assertSame('FY 2026-27', $fy->longLabel());
        self::assertSame('2026-04-01', $fy->startDate()->format('Y-m-d'));
        self::assertSame('2027-03-31', $fy->endDate()->format('Y-m-d'));
    }

    public function testMarchThirtyFirstIsLastDayOfPreviousFinancialYear(): void
    {
        $fy = FinancialYear::fromDate('2026-03-31');

        self::assertSame('2025-26', $fy->label());
        self::assertSame('2025-04-01', $fy->startDate()->format('Y-m-d'));
        self::assertSame('2026-03-31', $fy->endDate()->format('Y-m-d'));
    }

    public function testBoundaryDatesBelongToExactlyOneYear(): void
    {
        $fy = FinancialYear::fromStartYear(2026);

        self::assertTrue($fy->contains('2026-04-01'));
        self::assertTrue($fy->contains('2027-03-31'));
        self::assertFalse($fy->contains('2026-03-31'));
        self::assertFalse($fy->contains('2027-04-01'));
    }

    public function testAcceptsDateTimeImmutableAndIgnoresTimeOfDay(): void
    {
        $fy = FinancialYear::fromDate(new DateTimeImmutable('2027-03-31 23:59:59'));

        self::assertSame('2026-27', $fy->label());
        self::assertSame('00:00:00', $fy->startDate()->format('H:i:s'));
    }

    public function testLeapFebruaryInsideFinancialYear(): void
    {
        // FY2023-24 contains 29 Feb 2024.
        $fy = FinancialYear::fromDate('2024-02-29');

        self::assertSame('2023-24', $fy->label());
        self::assertTrue($fy->contains('2024-02-29'));
        self::assertSame(11, $fy->monthIndex('2024-02-29'));
        self::assertSame('2024-03-31', $fy->endDate()->format('Y-m-d'));
    }

    #[DataProvider('monthIndexCases')]
    public function testMonthIndexAprilIsOne(string $date, int $expected): void
    {
        self::assertSame($expected, FinancialYear::fromStartYear(2026)->monthIndex($date));
    }

    /** @return iterable<string, array{string, int}> */
    public static function monthIndexCases(): iterable
    {
        yield 'April' => ['2026-04-15', 1];
        yield 'May' => ['2026-05-15', 2];
        yield 'June' => ['2026-06-15', 3];
        yield 'July' => ['2026-07-15', 4];
        yield 'August' => ['2026-08-15', 5];
        yield 'September' => ['2026-09-15', 6];
        yield 'October' => ['2026-10-15', 7];
        yield 'November' => ['2026-11-15', 8];
        yield 'December' => ['2026-12-15', 9];
        yield 'January' => ['2027-01-15', 10];
        yield 'February' => ['2027-02-15', 11];
        yield 'March' => ['2027-03-15', 12];
    }

    public function testMonthIndexRejectsDateOutsideYear(): void
    {
        $this->expectException(InvalidDate::class);
        FinancialYear::fromStartYear(2026)->monthIndex('2027-04-01');
    }

    public function testAssessmentYearIsFinancialYearPlusOne(): void
    {
        $fy = FinancialYear::fromStartYear(2026);

        self::assertSame('2027-28', $fy->assessmentYear());
        self::assertSame('AY 2027-28', $fy->assessmentYearLabel());
    }

    public function testInvoiceSegment(): void
    {
        self::assertSame('26-27', FinancialYear::fromDate('2026-12-19')->invoiceSegment());
        self::assertSame('99-00', FinancialYear::fromStartYear(1999)->invoiceSegment());
        self::assertSame('1999-00', FinancialYear::fromStartYear(1999)->label());
    }

    public function testNextAndPrevious(): void
    {
        $fy = FinancialYear::fromStartYear(2026);

        self::assertSame('2027-28', $fy->next()->label());
        self::assertSame('2025-26', $fy->previous()->label());
        self::assertTrue($fy->next()->previous()->equals($fy));
        self::assertSame('2026-27', (string) $fy);
    }

    public function testQuarterForDate(): void
    {
        $fy = FinancialYear::fromStartYear(2026);

        self::assertSame(1, $fy->quarterFor('2026-06-30')->number());
        self::assertSame(2, $fy->quarterFor('2026-07-01')->number());
        self::assertSame(4, $fy->quarterFor('2027-03-31')->number());
    }

    public function testQuarterForRejectsOutsideDate(): void
    {
        $this->expectException(InvalidDate::class);
        FinancialYear::fromStartYear(2026)->quarterFor('2026-03-31');
    }

    #[DataProvider('invalidDateCases')]
    public function testInvalidDateStringsRejected(string $date): void
    {
        $this->expectException(InvalidDate::class);
        FinancialYear::fromDate($date);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidDateCases(): iterable
    {
        yield 'impossible day' => ['2026-02-30'];
        yield 'non-leap Feb 29' => ['2027-02-29'];
        yield 'month 13' => ['2026-13-01'];
        yield 'ambiguous slash format' => ['01/04/2026'];
        yield 'empty' => [''];
        yield 'junk' => ['next April'];
        yield 'datetime string' => ['2026-04-01 10:00:00'];
    }

    #[DataProvider('invalidYearCases')]
    public function testInvalidStartYearsRejected(int $year): void
    {
        $this->expectException(InvalidYear::class);
        FinancialYear::fromStartYear($year);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidYearCases(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-2026];
        yield 'too early' => [1899];
        yield 'too late' => [9999];
    }

    public function testDateBeforeSupportedRangeRejected(): void
    {
        $this->expectException(InvalidYear::class);
        FinancialYear::fromDate('1899-06-01');
    }
}
