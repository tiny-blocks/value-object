<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use DateTimeInterface;
use TinyBlocks\Vo\ValueObject;
use UnitEnum;

final readonly class ObjectForm
{
    private const string MOMENT = 'U.u e';

    public static function of(object $subject): array
    {
        return match (true) {
            $subject instanceof ValueObject                   => [$subject->hashCode()],
            $subject instanceof UnitEnum                      => [$subject::class, $subject->name],
            EqualityContract::isDeclaredBy(subject: $subject) => [
                $subject::class,
                StructuralForm::of(subject: $subject->hashCode())
            ],
            $subject instanceof DateTimeInterface             => [$subject::class, $subject->format(self::MOMENT)],
            default                                           => [ObjectIdentity::of(subject: $subject)]
        };
    }
}
