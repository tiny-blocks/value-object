<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

final readonly class ArrayEquality
{
    public static function areEqual(array $left, array $right): bool
    {
        if (array_keys($left) !== array_keys($right)) {
            return false;
        }

        foreach ($left as $key => $element) {
            if (!StructuralEquality::areEqual(left: $element, right: $right[$key])) {
                return false;
            }
        }

        return true;
    }
}
