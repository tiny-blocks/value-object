<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Models;

use DateTimeImmutable;
use Override;

final class ShortDate extends DateTimeImmutable
{
    #[Override]
    public function format(string $format): string
    {
        return parent::format('Y-m-d');
    }
}
