<?php

declare(strict_types=1);

namespace TinyBlocks\Vo;

use TinyBlocks\Vo\Internal\ClassLayout;
use TinyBlocks\Vo\Internal\Elements;

/**
 * Default implementation of {@see ValueObject}, driven by the whole state of the class that uses it.
 *
 * @phpstan-require-implements ValueObject
 */
trait ValueObjectBehavior
{
    public function equals(ValueObject $other): bool
    {
        if ($this === $other) {
            return true;
        }

        if ($this::class !== $other::class) {
            return false;
        }

        $layout = ClassLayout::of(subject: $this);
        $state = $layout->stateOf(subject: $this);
        $otherState = $layout->stateOf(subject: $other);

        return $state === $otherState || new Elements(elements: $state)->matches(others: $otherState);
    }

    public function hashCode(): string
    {
        $state = ClassLayout::of(subject: $this)->stateOf(subject: $this);

        return new Elements(elements: $state)->hashFor(class: $this::class);
    }
}
