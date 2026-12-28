<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use WeakMap;

final class ObjectIdentity
{
    private const int TOKEN_LENGTH = 16;

    private function __construct()
    {
    }

    public static function of(object $subject): string
    {
        /** @var WeakMap<object, string> $tokens */
        static $tokens = new WeakMap();

        return $tokens[$subject] ??= random_bytes(self::TOKEN_LENGTH);
    }
}
