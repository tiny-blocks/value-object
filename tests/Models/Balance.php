<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final class Balance implements ValueObject
{
    use ValueObjectBehavior;

    public Balance $zero { get => new Balance(cents: 0); }

    public function __construct(public readonly int $cents)
    {
    }
}
