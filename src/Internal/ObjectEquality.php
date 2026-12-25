<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use DateTimeInterface;
use TinyBlocks\Vo\ValueObject;
use UnitEnum;

final readonly class ObjectEquality
{
    public static function areEqual(object $left, object $right): bool
    {
        return match (true) {
            $left === $right                               => true,
            $left instanceof ValueObject && $right instanceof ValueObject
                                                           => $left->equals($right),
            $left::class !== $right::class,
            $left instanceof UnitEnum                      => false,
            EqualityContract::isDeclaredBy(subject: $left) => $left->equals($right) === true,
            $left instanceof DateTimeInterface             => ObjectForm::of(subject: $left)
                === ObjectForm::of(subject: $right),
            default                                        => false
        };
    }
}
