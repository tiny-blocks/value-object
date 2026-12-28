<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

final class Article extends Page
{
    public function __construct(public readonly string $title)
    {
    }
}
