<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Point implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public float $latitude, public float $longitude)
    {
    }
}
