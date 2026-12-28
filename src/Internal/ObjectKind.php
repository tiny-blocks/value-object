<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use BcMath\Number;
use DateInterval;
use DateTimeInterface;
use DateTimeZone;
use TinyBlocks\Vo\ValueObject;
use UnitEnum;
use Uri\Rfc3986\Uri;
use Uri\WhatWg\Url;

use function date_format;
use function is_string;

enum ObjectKind: string
{
    private const string MOMENT = 'U.u e';
    private const string TIMEZONE = 'e';
    private const array NATIVE_CONTENT = [
        Uri::class          => 'toRawString',
        Url::class          => 'toAsciiString',
        Number::class       => '__toString',
        DateInterval::class => '__serialize',
        DateTimeZone::class => 'getName'
    ];

    case DATE = 'date';
    case ENUM = 'enum';
    case PLAIN = 'plain';
    case NATIVE = 'native';
    case EQUATABLE = 'equatable';
    case VALUE_OBJECT = 'value-object';

    public static function of(object $subject): ObjectKind
    {
        return match (true) {
            $subject instanceof ValueObject                   => ObjectKind::VALUE_OBJECT,
            $subject instanceof UnitEnum                      => ObjectKind::ENUM,
            EqualityContract::isDeclaredBy(subject: $subject) => ObjectKind::EQUATABLE,
            $subject instanceof DateTimeInterface             => ObjectKind::DATE,
            isset(self::NATIVE_CONTENT[$subject::class])      => ObjectKind::NATIVE,
            default                                           => ObjectKind::PLAIN
        };
    }

    public function formOf(object $subject): array
    {
        if ($this === ObjectKind::VALUE_OBJECT) {
            return [$subject->hashCode()];
        }

        if ($this === ObjectKind::PLAIN) {
            return [ObjectIdentity::of(subject: $subject)];
        }

        $content = match ($this) {
            ObjectKind::EQUATABLE => $subject->hashCode(),
            ObjectKind::ENUM      => $subject->name,
            ObjectKind::DATE      => date_format($subject, self::MOMENT),
            ObjectKind::NATIVE    => $subject->{self::NATIVE_CONTENT[$subject::class]}()
        };

        return is_string($content)
            ? [$subject::class, $content]
            : new Elements(elements: [$subject::class, $content])->form();
    }

    public function areEqual(object $left, object $right): bool
    {
        return match ($this) {
            ObjectKind::VALUE_OBJECT => $right instanceof ValueObject && $left->equals($right),
            ObjectKind::EQUATABLE    => $left::class === $right::class && $left->equals($right) === true,
            ObjectKind::DATE         => $left::class === $right::class
                && $left == $right
                && date_format($left, self::TIMEZONE) === date_format($right, self::TIMEZONE),
            ObjectKind::NATIVE       => $left::class === $right::class
                && $this->formOf(subject: $left) === $this->formOf(subject: $right),
            ObjectKind::ENUM,
            ObjectKind::PLAIN        => false
        };
    }
}
