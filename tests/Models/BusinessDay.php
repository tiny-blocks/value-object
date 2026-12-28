<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use DateTimeImmutable;

final class BusinessDay extends DateTimeImmutable
{
    public function equals(BusinessDay $other): bool
    {
        return $other->hashCode() === $this->hashCode();
    }

    public function hashCode(): string
    {
        return $this->format('Y-m-d');
    }
}
