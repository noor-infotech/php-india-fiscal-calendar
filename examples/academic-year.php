<?php

declare(strict_types=1);

// Academic years: April-start (default) and June-start sessions.
// Run: php examples/academic-year.php

require __DIR__ . '/../vendor/autoload.php';

use NoorInfotech\IndiaFiscalCalendar\AcademicYear;

$april = AcademicYear::fromDate('2026-12-19');
echo 'April-start session: ', $april->label(),
    ' (', $april->startDate()->format('Y-m-d'), ' to ', $april->endDate()->format('Y-m-d'), ')', PHP_EOL;
echo '  Month index: ', $april->monthIndex('2026-12-19'), PHP_EOL;

$june = AcademicYear::fromDate('2026-12-19', startMonth: 6);
echo 'June-start session: ', $june->label(),
    ' (', $june->startDate()->format('Y-m-d'), ' to ', $june->endDate()->format('Y-m-d'), ')', PHP_EOL;
echo '  Month index: ', $june->monthIndex('2026-12-19'), PHP_EOL;
echo '  Next session: ', $june->next()->label(), PHP_EOL;
