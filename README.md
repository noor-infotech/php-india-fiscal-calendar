# php-india-fiscal-calendar

Indian fiscal dates in plain PHP — **financial year** (1 April–31 March),
**quarters**, **GST monthly and quarterly (QRMP) periods**, **assessment
year**, invoice-number segments and **academic years** with a configurable
start month. Immutable value objects, typed exceptions, zero dependencies,
no framework required.

By [Noor Infotech & Software Solutions](https://noorinfotech.co.in),
Malegaon, India. Pairs naturally with
[php-gst-invoice](https://github.com/noor-infotech/php-gst-invoice):
work out which period an invoice belongs to, then calculate it.

## Install

```bash
composer require noor-infotech/php-india-fiscal-calendar
```

Requires PHP 8.2+.

## 30-second example

```php
use NoorInfotech\IndiaFiscalCalendar\FinancialYear;
use NoorInfotech\IndiaFiscalCalendar\GstPeriod;

$fy = FinancialYear::fromDate('2026-12-19');

echo $fy->longLabel();              // FY 2026-27
echo $fy->shortLabel();             // FY26-27
echo $fy->startDate()->format('Y-m-d'); // 2026-04-01
echo $fy->endDate()->format('Y-m-d');   // 2027-03-31
echo $fy->quarterFor('2026-12-19')->label(); // Q3 FY2026-27
echo $fy->monthIndex('2026-12-19'); // 9 (April = 1)
echo $fy->assessmentYearLabel();    // AY 2027-28
echo 'INV/' . $fy->invoiceSegment() . '/001'; // INV/26-27/001

$period = GstPeriod::monthly('2026-12-19');
echo $period->label();              // Dec 2026
echo $period->code();               // 122026 (MMYYYY, as on the GST portal)

echo GstPeriod::quarterly('2026-12-19')->label(); // Oct–Dec 2026 (Q3 FY2026-27)
```

Dates may be `DateTimeInterface` objects or ISO date strings
(`"2026-12-19"`). Ambiguous strings like `"19/12/2026"` and impossible
dates like `"2026-02-30"` are rejected with a typed exception instead of
being guessed or silently rolled over.

## Financial year and quarters

```php
use NoorInfotech\IndiaFiscalCalendar\FinancialYear;
use NoorInfotech\IndiaFiscalCalendar\Quarter;

FinancialYear::fromDate('2026-03-31')->label(); // 2025-26 (last day)
FinancialYear::fromDate('2026-04-01')->label(); // 2026-27 (first day)
FinancialYear::fromStartYear(2026)->label();    // 2026-27
FinancialYear::current()->label();              // today's FY

$fy = FinancialYear::fromStartYear(2026);
$fy->contains('2027-03-31');        // true
$fy->next()->label();               // 2027-28
$fy->previous()->label();           // 2025-26

foreach ($fy->quarters() as $quarter) {
    echo $quarter->label(), ': ',
        $quarter->startDate()->format('Y-m-d'), ' to ',
        $quarter->endDate()->format('Y-m-d'), PHP_EOL;
}
// Q1 FY2026-27: 2026-04-01 to 2026-06-30
// Q2 FY2026-27: 2026-07-01 to 2026-09-30
// Q3 FY2026-27: 2026-10-01 to 2026-12-31
// Q4 FY2026-27: 2027-01-01 to 2027-03-31

Quarter::fromDate('2026-12-19')->months(); // ['2026-10', '2026-11', '2026-12']
$fy->quarter(4)->next()->label();          // Q1 FY2027-28
```

## GST periods

```php
use NoorInfotech\IndiaFiscalCalendar\GstPeriod;

$monthly = GstPeriod::monthly('2026-04-15');
$monthly->code();                   // 042026
$monthly->label();                  // Apr 2026
$monthly->next()->code();           // 052026

$quarterly = GstPeriod::quarterly('2027-02-15'); // QRMP quarter
$quarterly->label();                // Jan–Mar 2027 (Q4 FY2026-27)
$quarterly->months();               // ['2027-01', '2027-02', '2027-03']
$quarterly->financialYear()->label(); // 2026-27
```

Quarterly periods are aligned with financial-year quarters
(Apr–Jun, Jul–Sep, Oct–Dec, Jan–Mar). The quarterly `code()` joins the
first and last monthly codes (`"012027-032027"`) as a library convenience —
it is not a GST portal code. The monthly `code()` is the portal's `MMYYYY`
format.

## Academic years

```php
use NoorInfotech\IndiaFiscalCalendar\AcademicYear;

AcademicYear::fromDate('2026-12-19')->label();            // 2026-27 (Apr–Mar)
AcademicYear::fromDate('2026-12-19', startMonth: 6)->label(); // 2026-27 (Jun–May)

$june = AcademicYear::fromStartYear(2026, startMonth: 6);
$june->startDate()->format('Y-m-d'); // 2026-06-01
$june->endDate()->format('Y-m-d');   // 2027-05-31
$june->monthIndex('2026-12-19');     // 7 (June = 1)
$june->next()->label();              // 2027-28
```

Any start month 1–12 works; a January-start session is labelled with the
single calendar year (`"2026"`).

## API

All classes are immutable (`readonly`) and live in
`NoorInfotech\IndiaFiscalCalendar`. Everywhere a date is accepted it may be
a `DateTimeInterface` or an ISO `YYYY-MM-DD` string.

### `FinancialYear`

| Method | Returns |
| --- | --- |
| `FinancialYear::fromDate($date)` | FY containing the date |
| `FinancialYear::fromStartYear(int $year, ?DateTimeZone $tz = null)` | FY starting 1 April of `$year` |
| `FinancialYear::current(?DateTimeZone $tz = null)` | FY containing today |
| `startYear()` / `endYear()` | `2026` / `2027` |
| `label()` / `shortLabel()` / `longLabel()` | `"2026-27"` / `"FY26-27"` / `"FY 2026-27"` |
| `assessmentYear()` / `assessmentYearLabel()` | `"2027-28"` / `"AY 2027-28"` |
| `invoiceSegment()` | `"26-27"` |
| `startDate()` / `endDate()` | `DateTimeImmutable` (midnight) |
| `contains($date)` | `bool` |
| `monthIndex($date)` | `1`–`12`, April = 1 (throws outside the FY) |
| `quarter(int $n)` / `quarterFor($date)` / `quarters()` | `Quarter` / `Quarter` / `list<Quarter>` |
| `next()` / `previous()` / `equals($other)` | `FinancialYear` / `FinancialYear` / `bool` |

### `Quarter`

| Method | Returns |
| --- | --- |
| `Quarter::fromDate($date)` | Quarter containing the date |
| `Quarter::fromFinancialYear(FinancialYear $fy, int $n)` | Quarter `$n` (1–4) of `$fy` |
| `number()` / `financialYear()` | `1`–`4` / `FinancialYear` |
| `label()` / `shortLabel()` | `"Q1 FY2026-27"` / `"Q1 FY26-27"` |
| `startDate()` / `endDate()` | `DateTimeImmutable` |
| `months()` / `monthLabels()` | `["2026-04", …]` / `["Apr 2026", …]` |
| `contains($date)` | `bool` |
| `next()` / `previous()` / `equals($other)` | crosses FY boundary after Q4 / before Q1 |

### `GstPeriod`

| Method | Returns |
| --- | --- |
| `GstPeriod::monthly($date)` / `GstPeriod::fromDate($date)` | Monthly period containing the date |
| `GstPeriod::quarterly($date)` | Quarterly (QRMP) period containing the date |
| `isMonthly()` / `isQuarterly()` | `bool` |
| `code()` | Monthly `"042026"` (MMYYYY); quarterly `"042026-062026"` |
| `label()` | `"Apr 2026"` / `"Apr–Jun 2026 (Q1 FY2026-27)"` |
| `startDate()` / `endDate()` / `months()` | `DateTimeImmutable` / `DateTimeImmutable` / `list<string>` |
| `financialYear()` / `quarter()` | `FinancialYear` / `Quarter` |
| `contains($date)` / `next()` / `previous()` / `equals($other)` | same-kind stepping |

### `AcademicYear`

| Method | Returns |
| --- | --- |
| `AcademicYear::fromDate($date, int $startMonth = 4)` | Session containing the date |
| `AcademicYear::fromStartYear(int $year, int $startMonth = 4, ?DateTimeZone $tz = null)` | Session starting in `$year` |
| `AcademicYear::current(int $startMonth = 4, ?DateTimeZone $tz = null)` | Session containing today |
| `startYear()` / `endYear()` / `startMonth()` | `int` |
| `label()` | `"2026-27"` (`"2026"` for January start) |
| `startDate()` / `endDate()` / `contains($date)` | `DateTimeImmutable` / `DateTimeImmutable` / `bool` |
| `monthIndex($date)` | `1`–`12`, start month = 1 (throws outside the session) |
| `next()` / `previous()` / `equals($other)` | keeps the same start month |

Invalid input throws typed exceptions (all extend
`InvalidArgumentException`): `InvalidDate`, `InvalidYear` (start year
outside 1900–9998), `InvalidStartMonth` (outside 1–12) and
`InvalidQuarter` (outside 1–4), in
`NoorInfotech\IndiaFiscalCalendar\Exception`.

Runnable scripts are in [`examples/`](examples/):
`financial-year.php`, `gst-periods.php` and `academic-year.php`.

## What this does not do

- **Date helpers only — not tax advice.** This library identifies which
  financial year, quarter, GST period or academic session a date falls in.
  It does not calculate tax, and it does not know **GST or income-tax
  filing due dates**, return types, QRMP eligibility, late fees or
  extensions. Due dates change by notification; always confirm them on
  the GST portal / Income Tax portal or with your CA.
- **No holiday or working-day calendar.** State and bank holidays vary;
  `startDate()`/`endDate()` are plain calendar dates.
- **Not affiliated** with the GSTN, the Income Tax Department or any
  government body. "GST" and "QRMP" are used descriptively.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security reports:
[SECURITY.md](SECURITY.md).

## Licence

MIT — see [LICENSE](LICENSE).

Built by Noor Infotech, Malegaon — school ERP, custom software and web
platforms since 2010. Questions about a project?
[Book a free consultation](https://noorinfotech.co.in).
