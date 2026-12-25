<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use DateTimeInterface;
use PropertyHookType;
use ReflectionClass;
use ReflectionProperty;

final readonly class ClassLayout
{
    /**
     * @param array<ReflectionProperty> $hooked
     * @param ReflectionClass<object> $reflection
     */
    private function __construct(private array $hooked, private ReflectionClass $reflection)
    {
    }

    public static function from(object $subject): ClassLayout
    {
        $declared = array_map(
            static fn(string $class): array => new ReflectionClass($class)->getProperties(),
            [$subject::class, ...array_values(class_parents($subject))]
        );
        $hooked = array_filter(
            array_merge(...$declared),
            static fn(ReflectionProperty $property): bool => $property->hasHook(PropertyHookType::Get)
        );

        return new ClassLayout(hooked: $hooked, reflection: new ReflectionClass($subject));
    }

    public function stateOf(object $subject): array
    {
        $instance = $this->reflection->initializeLazyObject($subject);
        $state = $instance instanceof DateTimeInterface ? (array) $instance : get_mangled_object_vars($instance);

        foreach ($this->hooked as $property) {
            $state[$property->getMangledName()] = $property->getValue($instance);
        }

        return $state;
    }
}
