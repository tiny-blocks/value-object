<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

final readonly class Passport extends IdentityDocument
{
    public function __construct(string $number, private string $country)
    {
        parent::__construct(number: $number);
    }
}
