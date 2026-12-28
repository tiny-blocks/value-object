<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use ReflectionMethod;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

final readonly class ContractMethod
{
    private const array ADMITTING_TYPES = ['self', 'mixed', 'object'];

    public function __construct(private ReflectionMethod $method)
    {
    }

    public function accepts(object $subject): bool
    {
        if (!$this->requires(arguments: 1)) {
            return false;
        }

        $declared = $this->method->getParameters()[0]->getType();
        $accepted = $declared instanceof ReflectionUnionType ? $declared->getTypes() : [$declared];

        return array_any(
            $accepted,
            static fn(?ReflectionType $type): bool => is_null($type) || (
                $type instanceof ReflectionNamedType
                && (in_array($type->getName(), self::ADMITTING_TYPES, true) || is_a($subject, $type->getName()))
            )
        );
    }

    public function requires(int $arguments): bool
    {
        return $this->method->isPublic()
            && !$this->method->isStatic()
            && $this->method->getNumberOfRequiredParameters() === $arguments;
    }
}
