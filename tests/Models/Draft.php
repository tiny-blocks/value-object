<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final class Draft implements ValueObject
{
    use ValueObjectBehavior;

    public string $title;

    public static function titled(string $title): Draft
    {
        $draft = new Draft();
        $draft->title = $title;

        return $draft;
    }
}
