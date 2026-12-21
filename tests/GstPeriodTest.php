<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Tests;

use NoorInfotech\IndiaFiscalCalendar\Exception\InvalidDate;
use NoorInfotech\IndiaFiscalCalendar\GstPeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GstPeriodTest extends TestCase
{
    public function testMonthlyPeriod(): void
    {
        $period = GstPeriod::monthly('2026-04-15');

        self::assertTrue($period->isMonthly());
        self::assertFalse($period->isQuarterly());
        self::assertSame('042026', $period->code());
        self::assertSame('Apr 2026', $period->label());
        self::assertSame('2026-04-01', $period->startDate()->format('Y-m-d'));
        self::assertSame('2026-04-30', $period->endDate()->format('Y-m-d'));
        self::assertSame(['2026-04'], $period->months());
        self::assertSame('2026-27', $period->financialYear()->label());
        self::assertSame('Q1 FY2026-27', $period->quarter()->label());
    }

    public function testFromDateIsMonthly(): void
    {
        self::assertTrue(GstPeriod::fromDate('2026-12-19')->equals(GstPeriod::monthly('2026-12-01')));
        self::assertSame('122026', GstPeriod::fromDate('2026-12-19')->code());
        self::assertSame('Dec 2026', (string) GstPeriod::fromDate('2026-12-19'));
    }

    #[DataProvider('monthlyCodeCases')]
    public function testMonthlyCodesAreMmYyyy(string $date, string $code, string $label, string $end): void
    {
        $period = GstPeriod::monthly($date);

        self::assertSame($code, $period->code());
        self::assertSame($label, $period->label());
        self::assertSame($end, $period->endDate()->format('Y-m-d'));
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function monthlyCodeCases(): iterable
    {
        yield 'January pads month' => ['2027-01-10', '012027', 'Jan 2027', '2027-01-31'];
        yield 'leap February' => ['2028-02-10', '022028', 'Feb 2028', '2028-02-29'];
        yield 'non-leap February' => ['2027-02-10', '022027', 'Feb 2027', '2027-02-28'];
        yield 'March is FY end' => ['2027-03-31', '032027', 'Mar 2027', '2027-03-31'];
    }

    public function testMonthlyPeriodFinancialYearForJanuaryToMarch(): void
    {
        // Jan–Mar 2027 still belong to FY2026-27.
        self::assertSame('2026-27', GstPeriod::monthly('2027-02-10')->financialYear()->label());
        self::assertSame('Q4 FY2026-27', GstPeriod::monthly('2027-02-10')->quarter()->label());
    }

    #[DataProvider('quarterlyCases')]
    public function testQuarterlyQrmpPeriods(
        string $date,
        string $label,
        string $code,
        string $start,
        string $end,
        array $months,
    ): void {
        $period = GstPeriod::quarterly($date);

        self::assertTrue($period->isQuarterly());
        self::assertFalse($period->isMonthly());
        self::assertSame($label, $period->label());
        self::assertSame($code, $period->code());
        self::assertSame($start, $period->startDate()->format('Y-m-d'));
        self::assertSame($end, $period->endDate()->format('Y-m-d'));
        self::assertSame($months, $period->months());
    }

    /** @return iterable<string, array{string, string, string, string, string, list<string>}> */
    public static function quarterlyCases(): iterable
    {
        yield 'Apr-Jun' => [
            '2026-05-20', 'Apr–Jun 2026 (Q1 FY2026-27)', '042026-062026',
            '2026-04-01', '2026-06-30', ['2026-04', '2026-05', '2026-06'],
        ];
        yield 'Jul-Sep' => [
            '2026-09-30', 'Jul–Sep 2026 (Q2 FY2026-27)', '072026-092026',
            '2026-07-01', '2026-09-30', ['2026-07', '2026-08', '2026-09'],
        ];
        yield 'Oct-Dec' => [
            '2026-12-19', 'Oct–Dec 2026 (Q3 FY2026-27)', '102026-122026',
            '2026-10-01', '2026-12-31', ['2026-10', '2026-11', '2026-12'],
        ];
        yield 'Jan-Mar crosses calendar year' => [
            '2027-02-15', 'Jan–Mar 2027 (Q4 FY2026-27)', '012027-032027',
            '2027-01-01', '2027-03-31', ['2027-01', '2027-02', '2027-03'],
        ];
    }

    public function testContains(): void
    {
        $monthly = GstPeriod::monthly('2026-04-15');
        self::assertTrue($monthly->contains('2026-04-01'));
        self::assertTrue($monthly->contains('2026-04-30'));
        self::assertFalse($monthly->contains('2026-05-01'));

        $quarterly = GstPeriod::quarterly('2026-05-20');
        self::assertTrue($quarterly->contains('2026-06-30'));
        self::assertFalse($quarterly->contains('2026-07-01'));
    }

    public function testNextAndPreviousMonthlyAcrossYearEnd(): void
    {
        $december = GstPeriod::monthly('2026-12-19');

        self::assertSame('012027', $december->next()->code());
        self::assertSame('112026', $december->previous()->code());
        self::assertTrue($december->next()->previous()->equals($december));
    }

    public function testNextAndPreviousQuarterlyAcrossFinancialYear(): void
    {
        $q4 = GstPeriod::quarterly('2027-02-15');

        self::assertSame('Apr–Jun 2027 (Q1 FY2027-28)', $q4->next()->label());
        self::assertSame('Oct–Dec 2026 (Q3 FY2026-27)', $q4->previous()->label());
        self::assertTrue($q4->next()->isQuarterly());
    }

    public function testMonthlyAndQuarterlyAreNotEqual(): void
    {
        self::assertFalse(GstPeriod::monthly('2026-04-01')->equals(GstPeriod::quarterly('2026-04-01')));
    }

    public function testInvalidDateRejected(): void
    {
        $this->expectException(InvalidDate::class);
        GstPeriod::monthly('2026-02-30');
    }
}
