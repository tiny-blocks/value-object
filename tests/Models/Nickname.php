<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;

final readonly class Nickname implements ValueObject
{
    public function __construct(private string $value)
    {
    }

    public function equals(ValueObject $nickname): bool
    {
        return $nickname instanceof Nickname && $nickname->value === $this->value;
    }

    public function hashCode(): string
    {
        return $this->value;
    }
}
