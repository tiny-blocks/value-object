<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

abstract class Page implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public ?string $language { get => ($this->language ??= 'en'); })
    {
    }
}
