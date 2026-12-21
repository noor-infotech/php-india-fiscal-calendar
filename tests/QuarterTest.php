<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Tests;

use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidQuarter;
use NoorInfotech\IndiaFiscalCalendar\FinancialYear;
use NoorInfotech\IndiaFiscalCalendar\Quarter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class QuarterTest extends TestCase
{
    #[DataProvider('quarterCases')]
    public function testAllFourQuarters(
        int $number,
        string $label,
        string $start,
        string $end,
        array $months,
    ): void {
        $quarter = FinancialYear::fromStartYear(2026)->quarter($number);

        self::assertSame($number, $quarter->number());
        self::assertSame($label, $quarter->label());
        self::assertSame($start, $quarter->startDate()->format('Y-m-d'));
        self::assertSame($end, $quarter->endDate()->format('Y-m-d'));
        self::assertSame($months, $quarter->months());
        self::assertSame('2026-27', $quarter->financialYear()->label());
    }

    /** @return iterable<string, array{int, string, string, string, list<string>}> */
    public static function quarterCases(): iterable
    {
        yield 'Q1 Apr-Jun' => [1, 'Q1 FY2026-27', '2026-04-01', '2026-06-30', ['2026-04', '2026-05', '2026-06']];
        yield 'Q2 Jul-Sep' => [2, 'Q2 FY2026-27', '2026-07-01', '2026-09-30', ['2026-07', '2026-08', '2026-09']];
        yield 'Q3 Oct-Dec' => [3, 'Q3 FY2026-27', '2026-10-01', '2026-12-31', ['2026-10', '2026-11', '2026-12']];
        yield 'Q4 Jan-Mar' => [4, 'Q4 FY2026-27', '2027-01-01', '2027-03-31', ['2027-01', '2027-02', '2027-03']];
    }

    public function testQuartersListAndLabels(): void
    {
        $quarters = FinancialYear::fromStartYear(2026)->quarters();

        self::assertCount(4, $quarters);
        self::assertSame(
            ['Q1 FY2026-27', 'Q2 FY2026-27', 'Q3 FY2026-27', 'Q4 FY2026-27'],
            array_map(static fn (Quarter $q): string => $q->label(), $quarters),
        );
        self::assertSame('Q1 FY26-27', $quarters[0]->shortLabel());
        self::assertSame(['Apr 2026', 'May 2026', 'Jun 2026'], $quarters[0]->monthLabels());
        self::assertSame('Q1 FY2026-27', (string) $quarters[0]);
    }

    public function testFromDateAndContains(): void
    {
        $quarter = Quarter::fromDate('2026-12-19');

        self::assertSame('Q3 FY2026-27', $quarter->label());
        self::assertTrue($quarter->contains('2026-10-01'));
        self::assertTrue($quarter->contains('2026-12-31'));
        self::assertFalse($quarter->contains('2027-01-01'));
        self::assertFalse($quarter->contains('2026-09-30'));
    }

    public function testLeapYearQ4(): void
    {
        $quarter = Quarter::fromDate('2024-02-29');

        self::assertSame('Q4 FY2023-24', $quarter->label());
        self::assertSame(['2024-01', '2024-02', '2024-03'], $quarter->months());
        self::assertSame('2024-03-31', $quarter->endDate()->format('Y-m-d'));
    }

    public function testNextCrossesFinancialYearAfterQ4(): void
    {
        $q4 = FinancialYear::fromStartYear(2026)->quarter(4);

        self::assertSame('Q1 FY2027-28', $q4->next()->label());
        self::assertSame('2027-04-01', $q4->next()->startDate()->format('Y-m-d'));
        self::assertTrue($q4->next()->previous()->equals($q4));
    }

    public function testPreviousCrossesFinancialYearBeforeQ1(): void
    {
        $q1 = FinancialYear::fromStartYear(2026)->quarter(1);

        self::assertSame('Q4 FY2025-26', $q1->previous()->label());
        self::assertSame('2026-03-31', $q1->previous()->endDate()->format('Y-m-d'));
    }

    #[DataProvider('invalidQuarterCases')]
    public function testInvalidQuarterNumbersRejected(int $number): void
    {
        $this->expectException(InvalidQuarter::class);
        FinancialYear::fromStartYear(2026)->quarter($number);
    }

    /** @return iterable<string, array{int}> */
    public static function invalidQuarterCases(): iterable
    {
        yield 'zero' => [0];
        yield 'five' => [5];
        yield 'negative' => [-1];
    }
}
