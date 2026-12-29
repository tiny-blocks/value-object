# Value Object

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/value-object/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Declaring](#declaring)
        - [Immutability](#immutability)
        - [Compared properties](#compared-properties)
        - [Extending a native class](#extending-a-native-class)
    + [Comparing](#comparing)
        - [equals](#equals)
        - [hashCode](#hashcode)
    + [Property rules](#property-rules)
        - [Property types](#property-types)
        - [Own equality](#own-equality)
        - [Custom rules](#custom-rules)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

A [value object](https://martinfowler.com/bliki/ValueObject.html) is a type identified only by its values, such as an
amount or an address. Two instances with the same values are the same thing, while an entity stays distinct because of
its identifier. PHP compares objects either by instance or with loose rules.

The library gives the `ValueObject` interface, with `equals` and `hashCode`, and the `ValueObjectBehavior` trait, which
implements both by comparing every property.

Documentation: [tiny-blocks.github.io/value-object](https://tiny-blocks.github.io/value-object/)

## Installation

```bash
composer require tiny-blocks/value-object
```

## How to use

Implement `ValueObject` and use `ValueObjectBehavior` in the class.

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

The short examples below use this `Amount` class.

### Declaring

#### Immutability

Declare the class as `readonly`, so PHP refuses any change after construction. In a class that can change, the hash
changes too, and an entry stored under it is lost.

#### Compared properties

Every property counts, whatever its visibility. This includes the private properties of parent classes. A static
property does not count, and neither does a virtual property, which stores nothing. Any other property with a `get` hook
counts by the value that the hook returns.

#### Extending a native class

A value object that extends a native date is compared by its moment and timezone as well. The content that other native
classes keep outside their properties, such as the elements of an `ArrayObject`, is not seen, unless a virtual property
returns it. Hold such an object in a property instead of extending its class.

### Comparing

#### equals

Tells whether two value objects have the same class and equal properties, by the rules of
[Property types](#property-types).

```php
$amount = new Amount(cents: 1050, currency: 'BRL');
$amount->equals(other: new Amount(cents: 1050, currency: 'brl')); # false
```

#### hashCode

Returns the same text for equal value objects. Use it as an array key, to find one or to remove repeated ones. Different
value objects can have the same hash too, so confirm a match with `equals`.

```php
$amount = new Amount(cents: 1050, currency: 'BRL');
$prices = [$amount->hashCode() => 'pear'];
$prices[new Amount(cents: 1050, currency: 'BRL')->hashCode()]; # pear
```

Do not store the hash. It is only guaranteed to be the same within one process.

### Property rules

#### Property types

Properties are compared recursively, and `hashCode` follows the same rules as `equals`.

| Property                                  | Equal when                                                        |
|-------------------------------------------|-------------------------------------------------------------------|
| Scalar or `null`                          | Identical with `===`.                                             |
| Array                                     | Same keys in the same order, with equal values.                   |
| Enum                                      | Same case.                                                        |
| `ValueObject`                             | Its own `equals` says so.                                         |
| Object with [own equality](#own-equality) | Same class, and its own `equals` says so.                         |
| Date (`DateTimeInterface`)                | Same class, same moment up to the microsecond, and same timezone. |
| Native number, timezone, interval, or URI | Same class and same content, so `1.50` is not `1.5`.              |
| Any other object, or a resource           | Same instance. The same content is **not** enough.                |

#### Own equality

An object that is not a `ValueObject` is compared through its own methods when both are public, `equals` has one
required argument that accepts the class of the object, and `hashCode` has none. Otherwise it is compared by instance.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Weight
{
    public function __construct(private int $grams)
    {
    }

    public function equals(Weight $other): bool
    {
        return $other->grams === $this->grams;
    }

    public function hashCode(): string
    {
        return (string)$this->grams;
    }
}

final readonly class Parcel implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(private Weight $weight)
    {
    }
}

$parcel = new Parcel(weight: new Weight(grams: 500));

$parcel->equals(other: new Parcel(weight: new Weight(grams: 500))); # true
```

A class that extends a native date and adds properties needs these two methods, or the added properties do not count.

#### Custom rules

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

Because the timezone counts, and it counts by name, so `UTC`, `Z`, and `+00:00` are different too. Two dates in
different timezones print different text and may give different results when a month is added, so one cannot replace the
other. When only the moment matters, use the `Moment` of [Custom rules](#custom-rules).

### 02. Why are two objects with the same content different?

The library cannot know which part of a plain object matters, so it compares the instance. A value object that holds one
has a different hash in each process. Give the object `equals` and `hashCode`, or wrap what matters in a value object.

## License

**Value Object** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
