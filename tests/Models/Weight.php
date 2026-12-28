<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

final readonly class Weight
{
    public function __construct(private int $grams)
    {
    }

    public function equals(Weight $other): bool
    {
        return $other->grams === $this->grams;
    }

    public function hashCode(): int
    {
        return $this->grams;
    }
}
