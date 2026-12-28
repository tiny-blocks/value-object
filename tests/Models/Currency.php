<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

enum Currency: string
{
    case BRL = 'BRL';
    case USD = 'USD';
    case EUR = 'EUR';
}
