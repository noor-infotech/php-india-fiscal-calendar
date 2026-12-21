<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Exception;

use InvalidArgumentException;

/** Thrown when a date string is not a real calendar date, or a date falls outside the period it was asked about. */
final class InvalidDate extends InvalidArgumentException
{
}
