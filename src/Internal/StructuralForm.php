<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

final readonly class StructuralForm
{
    private const string EXACT_FLOAT = 'E';

    public static function of(mixed $subject): mixed
    {
        return match (gettype($subject)) {
            'array'                         => [array_map(StructuralForm::of(...), $subject)],
            'double'                        => ['float', pack(self::EXACT_FLOAT, ($subject + 0.0))],
            'object'                        => ObjectForm::of(subject: $subject),
            'resource', 'resource (closed)' => [get_resource_id($subject)],
            default                         => $subject
        };
    }
}
