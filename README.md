# Value Object

[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Declaring a Value Object](#declaring-a-value-object)
    + [Comparing with equals](#comparing-with-equals)
    + [Hashing with hashCode](#hashing-with-hashcode)
    + [Behavior with nested types](#behavior-with-nested-types)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

A **V**alue **O**bject (**VO**) is a type that is distinguishable only by the state of its properties. Unlike an
entity, which has a unique identifier and remains distinct even if its properties are identical, VOs with the same
properties are considered equal.

This library exposes the `ValueObject` interface, which defines structural equality through `equals()` and a
deterministic hash through `hashCode()`, and the `ValueObjectBehavior` trait, which provides the default recursive
implementation for both operations.

More details about [VOs](https://martinfowler.com/bliki/ValueObject.html).

## Installation

```bash
composer require tiny-blocks/value-object
```

## How to use

### Declaring a Value Object

Declare your VO as `readonly class` (PHP 8.2+) so that PHP enforces immutability at the language level. Mutable
properties violate Value Object semantics even when `equals` and `hashCode` still function.

Every non-static property takes part in equality and hashing, whatever its visibility. This includes the private
properties declared by parent classes. A property with a `get` hook counts by the value that the hook returns.

A Value Object may extend a native date, and its moment and timezone then count as state. The state that other native
classes keep out of their properties, such as the elements of an `ArrayObject`, is not seen. Hold such an object in a
property instead of extending its class.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class TransactionId implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public string $value)
    {
    }
}
```

### Comparing with equals

The `equals` method compares two VOs structurally and recursively. Two VOs are equal when they share the same
concrete class and every paired property is equal.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class TransactionId implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public string $value)
    {
    }
}

$transactionId = new TransactionId(value: 'e6e2442f-3bd8-421f-9ac2-f9e26ac4abd2');
$otherTransactionId = new TransactionId(value: 'e6e2442f-3bd8-421f-9ac2-f9e26ac4abd2');

# true
$transactionId->equals(other: $otherTransactionId);
```

Equality is strict: two VOs of different classes with the same property values are **not** considered equal, even
when their shapes match. An instance is always equal to itself.

### Hashing with hashCode

The `hashCode` method returns a deterministic hash derived from the VO's structural state. The contract pairs with
`equals`: when `$a->equals($b)` holds, `$a->hashCode() === $b->hashCode()` also holds. Repeated calls on the same
instance return the same hash within a single process. Hashing takes time proportional to the size of the state.

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class TransactionId implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(public string $value)
    {
    }
}

$transactionId = new TransactionId(value: 'e6e2442f-3bd8-421f-9ac2-f9e26ac4abd2');
$otherTransactionId = new TransactionId(value: 'e6e2442f-3bd8-421f-9ac2-f9e26ac4abd2');

# true
$transactionId->hashCode() === $otherTransactionId->hashCode();
```

### Behavior with nested types

Comparison and hashing traverse properties recursively. The behavior for each property kind follows the table below,
and `hashCode` always follows the same rule as `equals`.

| Property kind                                            | Compared by                                                                        |
|----------------------------------------------------------|------------------------------------------------------------------------------------|
| Scalars (`bool`, `int`, ...) and `null`                  | Strict value (`===`). `0.0` and `-0.0` are equal and share the same hash.          |
| Arrays                                                   | Same keys in the same order, with values compared recursively.                     |
| `BackedEnum` and `UnitEnum`                              | Case.                                                                              |
| Nested `ValueObject`                                     | Its own `equals` and `hashCode`, including when the class overrides them.          |
| Objects that declare public `equals` and `hashCode`      | Those two methods, when both sides have the same class.                            |
| Dates (`DateTimeInterface`)                              | Same class, same moment up to the microsecond, and same timezone.                  |
| Other objects (`Closure`, `stdClass`, ...) and resources | Instance identity. Distinct instances with the same state are **not** equal.       |

An object that is not a `ValueObject` is compared through its own methods when `equals` takes one required argument
that accepts the object's own class, and `hashCode` takes none. Otherwise it is compared by instance identity.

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
        return (string) $this->grams;
    }
}

final readonly class Parcel implements ValueObject
{
    use ValueObjectBehavior;

    public function __construct(private Weight $weight, private DateTimeImmutable $postedAt)
    {
    }
}

$parcel = new Parcel(weight: new Weight(grams: 500), postedAt: new DateTimeImmutable('2026-01-01T10:00:00+00:00'));
$otherParcel = new Parcel(weight: new Weight(grams: 500), postedAt: new DateTimeImmutable('2026-01-01T10:00:00+00:00'));

# true
$parcel->equals(other: $otherParcel);
```

When a property must be compared in another way, for example a date by its moment alone, wrap it in a dedicated Value
Object that holds only the state that matters:

```php
<?php

declare(strict_types=1);

use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Moment implements ValueObject
{
    use ValueObjectBehavior;

    private function __construct(public string $iso8601)
    {
    }

    public static function from(DateTimeImmutable $instant): Moment
    {
        $utc = $instant->setTimezone(new DateTimeZone('UTC'));

        return new Moment(iso8601: $utc->format('Y-m-d\TH:i:s.uP'));
    }
}

$moment = Moment::from(instant: new DateTimeImmutable('2026-01-01T10:00:00+00:00'));
$otherMoment = Moment::from(instant: new DateTimeImmutable('2026-01-01T07:00:00-03:00'));

# true
$moment->equals(other: $otherMoment);
```

## FAQ

### 01. Why does `readonly class` matter?

Declaring a VO as `readonly class` makes immutability a language-level guarantee: the PHP runtime rejects any
attempt to mutate properties after construction, without requiring additional runtime checks. This is the
recommended form for all new VOs.

### 02. How is equality determined?

Two VOs are equal when they share the same concrete class and every paired property is equal. The comparison is
recursive, and [Behavior with nested types](#behavior-with-nested-types) lists the rule for each kind of property.

### 03. Is the hash stable across versions?

The hash is deterministic within a single process and consistent with `equals`: equal objects share the same hash.
Stability across library versions is not guaranteed and should not be relied upon for persistence.

### 04. Why does the timezone count when two dates are compared?

Equal values must be interchangeable. Two dates that point to the same moment in different timezones print different
text, and calendar operations such as adding a month may give different moments, so one cannot replace the other.
The name of the timezone is what counts, so `UTC` and `+00:00` are different too. Wrap the date in a dedicated Value
Object, as shown in [Behavior with nested types](#behavior-with-nested-types), when only the moment matters.

A subclass of the native dates that adds state of its own must declare `equals` and `hashCode` for that state to count.

### 05. What happens to an object without equality?

It is compared by instance identity, because the library cannot know which part of its state matters. Its hash is a
random token bound to that instance. The token never changes while the instance is alive and is never given to another
object, so two different objects never look equal. A Value Object that holds such an object has a different hash in
each process.

## License

Value Object is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
