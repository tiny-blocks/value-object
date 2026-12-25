<?php

declare(strict_types=1);

namespace TinyBlocks\Vo\Models;

interface Comparable
{
    public function equals(mixed $other): bool;
}
