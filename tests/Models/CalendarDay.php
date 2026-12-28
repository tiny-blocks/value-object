<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use DateTimeImmutable;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final class CalendarDay extends DateTimeImmutable implements ValueObject
{
    use ValueObjectBehavior;

    public CalendarDay $epoch { get => new CalendarDay('1970-01-01T00:00:00+00:00'); }
}
