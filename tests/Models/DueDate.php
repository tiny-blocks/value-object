<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use DateTimeImmutable;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final class DueDate extends DateTimeImmutable implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(string $moment, public readonly string $reason)
    {
        parent::__construct($moment);
    }
}
