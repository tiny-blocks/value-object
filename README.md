# Value Object

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/value-object/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [ValueObject](#valueobject)
    + [ValueObjectBehavior](#valueobjectbehavior)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Value Object](https://tiny-blocks.github.io/value-object/) compares PHP objects by their values, with an interface that
has `equals` and `hashCode`, and a trait that implements both by comparing every property.

A [value object](https://martinfowler.com/bliki/ValueObject.html) is a type identified only by its values, such as an
amount or an address. Two instances with the same values are the same thing, while an entity stays distinct because of
its identifier. PHP alone compares objects either by instance or with loose rules.

## Installation

```bash
composer require tiny-blocks/value-object
```

## How to use

Implement [ValueObject](#valueobject) and use [ValueObjectBehavior](#valueobjectbehavior) in the class.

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

The short examples below use this `Amount` class. The library has no exceptions of its own.

### ValueObject

The interface of a type that is compared by its values. [ValueObjectBehavior](#valueobjectbehavior) implements its two
methods.

#### ValueObject::equals

Tells whether two value objects have the same class and equal properties.

```php
$amount = new Amount(cents: 1050, currency: 'BRL');
$amount->equals(other: new Amount(cents: 1050, currency: 'brl')); # false
```

Properties are compared recursively. The type of each one decides the rule:

| Property                                  | Equal when                                                        |
|-------------------------------------------|-------------------------------------------------------------------|
| Scalar or `null`                          | Identical with `===`.                                             |
| Array                                     | Same keys in the same order, with equal values.                   |
| Enum                                      | Same case.                                                        |
| `ValueObject`                             | Its own `equals` says so.                                         |
| Object with its own equality              | Same class, and its own `equals` says so.                         |
| Date (`DateTimeInterface`)                | Same class, same moment up to the microsecond, and same timezone. |
| Native number, timezone, interval, or URI | Same class and same content, so `1.50` is not `1.5`.              |
| Any other object, or a resource           | Same instance. The same content is **not** enough.                |

An object that is not a `ValueObject` has its own equality when it has two public methods: `equals`, with one required
argument that accepts the class of the object, and `hashCode`, with none. Otherwise it follows the other rows of the
table.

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

#### ValueObject::hashCode

Returns the same text for equal value objects, by the rules of [ValueObject::equals](#valueobjectequals). Use it as an
array key, to find a value object or to remove repeated ones.

```php
$amount = new Amount(cents: 1050, currency: 'BRL');
$prices = [$amount->hashCode() => 'pear'];
$prices[new Amount(cents: 1050, currency: 'BRL')->hashCode()]; # pear
```

Different value objects can have the same hash too, so confirm a match with `equals`. Do not store the hash. It is only
guaranteed to be the same within one process.

### ValueObjectBehavior

The trait that implements [ValueObject::equals](#valueobjectequals) and [ValueObject::hashCode](#valueobjecthashcode)
over the properties of the class.

Declare the class as `readonly`, so PHP refuses any change after construction. In a class that can change, the hash
changes too, and an entry stored under it is lost.

Every property counts, whatever its visibility. This includes the private properties of parent classes. A static
property does not count, and neither does a virtual property, which stores nothing. Any other property with a `get` hook
counts by the value that the hook returns.

A value object that extends a native date is compared by its moment and timezone as well. The content that other native
classes keep outside their properties, such as the elements of an `ArrayObject`, is not seen, unless a virtual property
returns it. Hold such an object in a property instead of extending its class.

## FAQ

### 01. Why are two dates with the same moment different?

Because the timezone counts, and it counts by name, so `UTC`, `Z`, and `+00:00` are different too. Two dates in
different timezones print different text and may give different results when a month is added, so one cannot replace the
other.

### 02. How does a property follow another rule?

Wrap it in a value object that holds only what matters. This one makes two dates equal when they are the same moment,
whatever the timezone.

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

### 03. Why are two objects with the same content different?

The library cannot know which part of a plain object matters, so it compares the instance. A value object that holds one
has a different hash in each process. Give the object `equals` and `hashCode`, or wrap what matters in a value object.

## License

**Value Object** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
