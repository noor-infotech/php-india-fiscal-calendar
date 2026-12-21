<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Exception;

use InvalidArgumentException;

/** Thrown when a quarter number is not between 1 and 4. */
final class InvalidQuarter extends InvalidArgumentException
{
}
