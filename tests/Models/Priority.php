<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

enum Priority: int
{
    case LOW = 1;
    case HIGH = 2;
    case URGENT = 9;

    public function equals(Priority $other): bool
    {
        return abs($other->value - $this->value) <= 1;
    }

    public function hashCode(): string
    {
        return Priority::class;
    }
}
