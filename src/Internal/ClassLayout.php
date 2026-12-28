<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use DateTimeInterface;
use PropertyHookType;
use ReflectionClass;
use ReflectionProperty;
use TinyBlocks\Vo\ValueObject;

use function get_mangled_object_vars;

final class ClassLayout
{
    /** @var array<class-string, ClassLayout> */
    private static array $layouts = [];

    /**
     * @param array<string, ReflectionProperty> $hooked
     * @param ReflectionClass<object> $reflection
     */
    private function __construct(private readonly array $hooked, private readonly ReflectionClass $reflection)
    {
    }

    public static function of(ValueObject $subject): ClassLayout
    {
        if (isset(ClassLayout::$layouts[$subject::class])) {
            return ClassLayout::$layouts[$subject::class];
        }

        $lineage = array_map(
            static fn(string $class): ReflectionClass => new ReflectionClass($class),
            [$subject::class, ...array_values(class_parents($subject))]
        );
        $hidesContent = array_any(
            $lineage,
            static fn(ReflectionClass $class): bool => $class->isInternal()
                && !$class->implementsInterface(DateTimeInterface::class)
        );
        $declared = array_map(static fn(ReflectionClass $class): array => $class->getProperties(), $lineage);
        $counted = array_filter(
            array_merge(...$declared),
            static fn(ReflectionProperty $property): bool => $property->hasHook(PropertyHookType::Get)
                && ($hidesContent || !$property->isVirtual())
        );
        $hooked = [];

        foreach ($counted as $property) {
            $hooked[$property->getMangledName()] = $property;
        }

        return ClassLayout::$layouts[$subject::class] = new ClassLayout(hooked: $hooked, reflection: $lineage[0]);
    }

    public function stateOf(ValueObject $subject): array
    {
        $instance = $this->reflection->initializeLazyObject($subject);
        $state = $instance instanceof DateTimeInterface ? (array)$instance : get_mangled_object_vars($instance);

        foreach ($this->hooked as $name => $property) {
            unset($state[$name]);
            $state[$name] = $property->getValue($instance);
        }

        return $state;
    }
}
