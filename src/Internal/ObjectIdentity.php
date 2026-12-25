<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use WeakMap;

final readonly class ObjectIdentity
{
    private const int TOKEN_LENGTH = 16;

    public static function of(object $subject): string
    {
        /** @var WeakMap<object, string> $tokens */
        static $tokens = new WeakMap();

        return $tokens[$subject] ??= random_bytes(self::TOKEN_LENGTH);
    }
}
