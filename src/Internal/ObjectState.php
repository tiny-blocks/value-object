<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

final class ObjectState
{
    /** @var array<class-string, ClassLayout> */
    private static array $layouts = [];

    public static function of(object $subject): array
    {
        $layout = ObjectState::$layouts[$subject::class] ??= ClassLayout::from(subject: $subject);

        return $layout->stateOf(subject: $subject);
    }
}
