<?php

declare(strict_types=1);

// Financial year, quarter, assessment year and an invoice-number segment.
// Run: php examples/financial-year.php

require __DIR__ . '/../vendor/autoload.php';

use NoorInfotech\IndiaFiscalCalendar\FinancialYear;

$fy = FinancialYear::fromDate('2026-12-19');

echo $fy->longLabel(), ' (', $fy->shortLabel(), ')', PHP_EOL;
echo 'Runs ', $fy->startDate()->format('Y-m-d'), ' to ', $fy->endDate()->format('Y-m-d'), PHP_EOL;
echo 'Quarter: ', $fy->quarterFor('2026-12-19')->label(), PHP_EOL;
echo 'Month index (Apr = 1): ', $fy->monthIndex('2026-12-19'), PHP_EOL;
echo 'Assessment year: ', $fy->assessmentYearLabel(), PHP_EOL;
echo 'Invoice number: INV/', $fy->invoiceSegment(), '/001', PHP_EOL;
echo 'Next: ', $fy->next()->longLabel(), PHP_EOL;
