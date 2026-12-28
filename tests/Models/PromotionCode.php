<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

readonly class PromotionCode implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public string $value)
    {
    }

    public function equals(ValueObject $other): bool
    {
        return $other instanceof PromotionCode && $other->hashCode() === $this->hashCode();
    }

    public function hashCode(): string
    {
        return strtolower($this->value);
    }
}
