<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Exception;

use InvalidArgumentException;

/** Thrown when an academic-year start month is not between 1 (January) and 12 (December). */
final class InvalidStartMonth extends InvalidArgumentException
{
}
