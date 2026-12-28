<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

final readonly class Temperature
{
    public function __construct(private float $celsius)
    {
    }

    public function equals(Temperature $other): bool
    {
        return $other->celsius === $this->celsius;
    }

    public function hashCode(): float
    {
        return $this->celsius;
    }
}
