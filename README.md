# Value Object

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/value-object/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Declaring a value object](#declaring-a-value-object)
    + [Hashing](#hashing)
    + [How each property is compared](#how-each-property-is-compared)
    + [Comparing in another way](#comparing-in-another-way)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

A [value object](https://martinfowler.com/bliki/ValueObject.html) is a type identified only by its values, such as an
amount or an address. Two instances with the same values are the same thing, while PHP compares objects either by
instance or with loose rules.

The library gives the `ValueObject` interface, with `equals()` and `hashCode()`, and the `ValueObjectBehavior` trait,
which implements both by comparing every property.

## Installation

```bash
composer require tiny-blocks/value-object
```

## How to use

### Declaring a value object

Implement `ValueObject` and use `ValueObjectBehavior`. Declare the class as `readonly`, so PHP refuses any change after
construction.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Amount implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public int $cents, public string $currency)
    {
    }
}

$amount = new Amount(cents: 1050, currency: 'BRL');

$amount->equals(other: new Amount(cents: 1050, currency: 'BRL')); # true
$amount->equals(other: new Amount(cents: 1050, currency: 'USD')); # false
```

Two value objects are equal when they have the same class and all their properties are equal. Private properties and the
ones of parent classes count too.

### Hashing

`hashCode()` returns the same text for equal value objects, which makes it a good array key to index or deduplicate
them.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Amount implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public int $cents, public string $currency)
    {
    }
}

$unique = [];

foreach ([10, 20, 10] as $cents) {
    $amount = new Amount(cents: $cents, currency: 'BRL');
    $unique[$amount->hashCode()] = $amount;
}

count($unique); # 2
```

Do not store the hash. It is only guaranteed to be the same within one process.

### How each property is compared

Properties are compared recursively, and `hashCode()` follows the same rules as `equals()`.

| Property                                            | Equal when                                                            |
|-----------------------------------------------------|-----------------------------------------------------------------------|
| Scalar or `null`                                    | Identical with `===`.                                                 |
| Array                                               | Same keys in the same order, with equal values.                       |
| Enum                                                | Same case.                                                            |
| `ValueObject`                                       | Its own `equals()` says so.                                           |
| Object with public `equals()` and `hashCode()`      | Same class, and its own `equals()` says so.                           |
| Date (`DateTimeInterface`)                          | Same class, same moment up to the microsecond, and same timezone.     |
| Any other object, such as `stdClass`, or a resource | Same instance. Two instances with the same content are **not** equal. |

A native class keeps some of its content outside its properties, such as the elements of an `ArrayObject`. Hold it in a
property instead of extending it, because `equals()` does not see that content. The native dates have no such limit.

### Comparing in another way

When a property must follow another rule, wrap it in a value object that holds only what matters. This one makes two
dates equal when they are the same moment, whatever the timezone.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Moment implements ValueObject
{
    use ValueObjectBehavior;

    private function __construct(public string $value)
    {
    }

    public static function from(DateTimeImmutable $instant): Moment
    {
        return new Moment(value: $instant->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.u'));
    }
}

$moment = Moment::from(instant: new DateTimeImmutable('2026-01-01T10:00:00+00:00'));

$moment->equals(other: Moment::from(instant: new DateTimeImmutable('2026-01-01T07:00:00-03:00'))); # true
```

## FAQ

### 01. Why are two dates with the same moment different?

Because the timezone counts, and it counts by name, so `UTC` and `+00:00` are different too. Two dates in different
timezones print different text and may give different results when a month is added. Use the `Moment` of
[Comparing in another way](#comparing-in-another-way) when only the moment matters.

## License

**Value Object** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
