<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

abstract readonly class IdentityDocument implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(private string $number)
    {
    }
}
