<?php

declare(strict_types=1);

namespace NoorInfotech\IndiaFiscalCalendar\Exception;

use InvalidArgumentException;

/** Thrown when a year is outside the supported range (1900–9998 for a period's start year). */
final class InvalidYear extends InvalidArgumentException
{
}
