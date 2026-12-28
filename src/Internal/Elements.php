<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Internal;

use function array_keys;
use function gettype;
use function hash;
use function is_array;
use function is_object;
use function serialize;

final readonly class Elements
{
    private const string ALGORITHM = 'xxh128';
    private const string EXACT_FLOAT = 'E';

    public function __construct(private array $elements)
    {
    }

    public function form(): array
    {
        $form = [];

        foreach ($this->elements as $key => $element) {
            $form[$key] = match (gettype($element)) {
                'array'                         => [new Elements(elements: $element)->form()],
                'double'                        => ['float', pack(self::EXACT_FLOAT, ($element + 0.0))],
                'object'                        => ObjectKind::of(subject: $element)->formOf(subject: $element),
                'resource', 'resource (closed)' => [get_resource_id($element)],
                default                         => $element
            };
        }

        return $form;
    }

    public function hashFor(string $class): string
    {
        return hash(self::ALGORITHM, serialize([$class, [$this->form()]]));
    }

    public function matches(array $others): bool
    {
        $isEqual = array_keys($this->elements) === array_keys($others);

        foreach ($this->elements as $key => $element) {
            if (!$isEqual) {
                return false;
            }

            $other = $others[$key];
            $isEqual = match (true) {
                is_array($element) && is_array($other)   => new Elements(elements: $element)->matches(others: $other),
                $element === $other                      => true,
                is_object($element) && is_object($other) => ObjectKind::of(subject: $element)->areEqual(
                    left: $element,
                    right: $other
                ),
                default                                  => false
            };
        }

        return $isEqual;
    }
}
