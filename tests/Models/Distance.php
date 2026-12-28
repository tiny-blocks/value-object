<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

final readonly class Distance
{
    public function __construct(private int $meters)
    {
    }

    public function equals(Distance $other): bool
    {
        return $other->meters === $this->meters;
    }

    public function hashCode(): int
    {
        return $this->meters;
    }
}
