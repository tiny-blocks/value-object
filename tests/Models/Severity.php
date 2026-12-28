<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;

enum Severity: int implements ValueObject
{
    case INFO = 1;
    case ERROR = 4;
    case NOTICE = 2;

    public function equals(ValueObject $other): bool
    {
        return $other instanceof Severity && $other->hashCode() === $this->hashCode();
    }

    public function hashCode(): string
    {
        return $this === Severity::ERROR ? 'failure' : 'message';
    }
}
