<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use TinyBlocks\Vo\ValueObject;

final readonly class ValueObjectHash
{
    private const string ALGORITHM = 'xxh128';

    public static function hash(ValueObject $subject): string
    {
        $state = StructuralForm::of(subject: ObjectState::of(subject: $subject));

        return hash(self::ALGORITHM, serialize([$subject::class, $state]));
    }
}
