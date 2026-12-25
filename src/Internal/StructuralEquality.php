<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

final readonly class StructuralEquality
{
    public static function areEqual(mixed $left, mixed $right): bool
    {
        return match (true) {
            is_array($left) && is_array($right)   => ArrayEquality::areEqual(left: $left, right: $right),
            is_object($left) && is_object($right) => ObjectEquality::areEqual(left: $left, right: $right),
            default                               => $left === $right
        };
    }
}
