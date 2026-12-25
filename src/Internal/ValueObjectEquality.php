<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use TinyBlocks\Vo\ValueObject;

final readonly class ValueObjectEquality
{
    public static function areEqual(ValueObject $left, ValueObject $right): bool
    {
        if ($left === $right) {
            return true;
        }

        if ($left::class !== $right::class) {
            return false;
        }

        $leftState = ObjectState::of(subject: $left);
        $rightState = ObjectState::of(subject: $right);

        return $leftState === $rightState || ArrayEquality::areEqual(left: $leftState, right: $rightState);
    }
}
