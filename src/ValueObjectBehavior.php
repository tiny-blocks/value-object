<?php

declare(strict_types=1);

namespace TinyBlocks\Vo;

use TinyBlocks\Vo\Internal\ValueObjectEquality;
use TinyBlocks\Vo\Internal\ValueObjectHash;

/**
 * Default implementation of {@see ValueObject}, driven by the whole state of the class that uses it.
 */
trait ValueObjectBehavior
{
    public function equals(ValueObject $other): bool
    {
        return ValueObjectEquality::areEqual(left: $this, right: $other);
    }

    public function hashCode(): string
    {
        return ValueObjectHash::hash(subject: $this);
    }
}
