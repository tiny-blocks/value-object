<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use ReflectionMethod;

final class EqualityContract
{
    /** @var array<class-string, bool> */
    private static array $classes = [];

    public static function isDeclaredBy(object $subject): bool
    {
        return EqualityContract::$classes[$subject::class] ??= method_exists($subject, 'equals')
            && method_exists($subject, 'hashCode')
            && new ContractMethod(method: new ReflectionMethod($subject, 'hashCode'))->requires(arguments: 0)
            && new ContractMethod(method: new ReflectionMethod($subject, 'equals'))->requires(arguments: 1)
            && new ContractMethod(method: new ReflectionMethod($subject, 'equals'))->admits(subject: $subject);
    }
}
