<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use ArrayObject;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * @extends ArrayObject<int, string>
 */
final class Labels extends ArrayObject implements ValueObject
{
    use ValueObjectBehavior;

    public string $text { get => implode(', ', parent::getArrayCopy()); }
}
