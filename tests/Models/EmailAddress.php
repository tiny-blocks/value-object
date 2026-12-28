<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

class EmailAddress implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(private string $address { get => strtolower($this->address); })
    {
    }
}
