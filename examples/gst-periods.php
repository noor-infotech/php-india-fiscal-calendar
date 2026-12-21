<?php

declare(strict_types=1);

// GST monthly and quarterly (QRMP) periods for a date.
// Period identification only — no due dates; confirm those on the GST portal.
// Run: php examples/gst-periods.php

require __DIR__ . '/../vendor/autoload.php';

use NoorInfotech\IndiaFiscalCalendar\GstPeriod;

$monthly = GstPeriod::monthly('2026-12-19');
echo 'Monthly: ', $monthly->label(), ' (code ', $monthly->code(), ')', PHP_EOL;
echo '  ', $monthly->startDate()->format('Y-m-d'), ' to ', $monthly->endDate()->format('Y-m-d'), PHP_EOL;
echo '  Next period code: ', $monthly->next()->code(), PHP_EOL;

$quarterly = GstPeriod::quarterly('2026-12-19');
echo 'Quarterly (QRMP): ', $quarterly->label(), PHP_EOL;
echo '  Months: ', implode(', ', $quarterly->months()), PHP_EOL;
echo '  Next: ', $quarterly->next()->label(), PHP_EOL;
