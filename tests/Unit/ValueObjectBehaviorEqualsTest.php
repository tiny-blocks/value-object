<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Unit;

use BcMath\Number;
use Countable;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use stdClass;
use Stringable;
use Test\TinyBlocks\Vo\Models\Article;
use Test\TinyBlocks\Vo\Models\Balance;
use Test\TinyBlocks\Vo\Models\BillingEmail;
use Test\TinyBlocks\Vo\Models\BusinessDay;
use Test\TinyBlocks\Vo\Models\CalendarDay;
use Test\TinyBlocks\Vo\Models\Comparable;
use Test\TinyBlocks\Vo\Models\Coordinate;
use Test\TinyBlocks\Vo\Models\Currency;
use Test\TinyBlocks\Vo\Models\Distance;
use Test\TinyBlocks\Vo\Models\Draft;
use Test\TinyBlocks\Vo\Models\DueDate;
use Test\TinyBlocks\Vo\Models\EmailAddress;
use Test\TinyBlocks\Vo\Models\Invoice;
use Test\TinyBlocks\Vo\Models\Labels;
use Test\TinyBlocks\Vo\Models\MixedVisibilityProfile;
use Test\TinyBlocks\Vo\Models\Money;
use Test\TinyBlocks\Vo\Models\Nickname;
use Test\TinyBlocks\Vo\Models\Order;
use Test\TinyBlocks\Vo\Models\Passport;
use Test\TinyBlocks\Vo\Models\Period;
use Test\TinyBlocks\Vo\Models\Point;
use Test\TinyBlocks\Vo\Models\Priority;
use Test\TinyBlocks\Vo\Models\PrivateMoney;
use Test\TinyBlocks\Vo\Models\Profile;
use Test\TinyBlocks\Vo\Models\PromotionCode;
use Test\TinyBlocks\Vo\Models\Rating;
use Test\TinyBlocks\Vo\Models\Severity;
use Test\TinyBlocks\Vo\Models\ShortDate;
use Test\TinyBlocks\Vo\Models\VoucherCode;
use Test\TinyBlocks\Vo\Models\Weight;
use TinyBlocks\Vo\Internal\ClassLayout;
use TinyBlocks\Vo\Internal\EqualityContract;
use Uri\Rfc3986\Uri;
use Uri\WhatWg\Url;

final class ValueObjectBehaviorEqualsTest extends TestCase
{
    public function testEqualsWhenReadHookValuesMatchThenReturnsTrue(): void
    {
        /** @Given an EmailAddress whose get hook lowers the stored text */
        $left = new EmailAddress(address: 'ADA@example.com');

        /** @And another EmailAddress stored in lower case */
        $right = new EmailAddress(address: 'ada@example.com');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenInvokedOnSameInstanceThenReturnsTrue(): void
    {
        /** @Given a Money instance */
        $money = new Money(amount: 10, currency: Currency::EUR);

        /** @When comparing the instance against itself */
        $areEqual = $money->equals(other: $money);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenReadHookValuesDifferThenReturnsFalse(): void
    {
        /** @Given an EmailAddress whose value is read through a get hook */
        $left = new EmailAddress(address: 'ada@example.com');

        /** @And another EmailAddress for another person */
        $right = new EmailAddress(address: 'alan@example.com');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenScalarPropertyDiffersThenReturnsFalse(): void
    {
        /** @Given a Money instance for one hundred BRL */
        $left = new Money(amount: 100, currency: Currency::BRL);

        /** @And another Money instance with a different amount */
        $right = new Money(amount: 200, currency: Currency::BRL);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenZerosHaveOppositeSignsThenReturnsTrue(): void
    {
        /** @Given a Point at the origin */
        $left = new Point(latitude: 0.0, longitude: 0.0);

        /** @And another Point at the origin, reached through negative zero */
        $right = new Point(latitude: -0.0, longitude: 0.0);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDateDeclaresItsOwnEqualityThenItIsUsed(): void
    {
        /** @Given an Order holding a BusinessDay, a native date whose own equality ignores the hour */
        $left = new Order(items: [new BusinessDay('2026-01-05T09:00:00+00:00')], number: 1);

        /** @And another Order holding the same day at another hour */
        $right = new Order(items: [new BusinessDay('2026-01-05T17:00:00+00:00')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenPrivatePropertyDiffersThenReturnsFalse(): void
    {
        /** @Given a PrivateMoney instance for one hundred BRL */
        $left = new PrivateMoney(amount: 100, currency: Currency::BRL);

        /** @And another PrivateMoney instance with a different amount */
        $right = new PrivateMoney(amount: 200, currency: Currency::BRL);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenDatesAreOfDifferentClassesThenReturnsFalse(): void
    {
        /** @Given an Order holding an immutable date */
        $left = new Order(items: [new DateTimeImmutable('2026-01-01T00:00:00+00:00')], number: 1);

        /** @And another Order holding a mutable date with the same state */
        $right = new Order(items: [new DateTime('2026-01-01T00:00:00+00:00')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenPlainObjectsHaveNoEqualityThenReturnsFalse(): void
    {
        /** @Given an Order holding an object without equality of its own */
        $left = new Order(items: [new stdClass()], number: 1);

        /** @And another Order holding a distinct object of the same class */
        $right = new Order(items: [new stdClass()], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenSameClassAndAllScalarsMatchThenReturnsTrue(): void
    {
        /** @Given a Money instance priced in BRL */
        $left = new Money(amount: 100, currency: Currency::BRL);

        /** @And another Money instance with identical scalar state */
        $right = new Money(amount: 100, currency: Currency::BRL);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDatesDifferByOneMicrosecondThenReturnsFalse(): void
    {
        /** @Given a Period starting at midnight */
        $left = new Period(
            startAt: new DateTimeImmutable('2026-01-01T00:00:00.000001+00:00'),
            endAt: new DateTimeImmutable('2026-12-31T23:59:59+00:00')
        );

        /** @And another Period starting one microsecond later */
        $right = new Period(
            startAt: new DateTimeImmutable('2026-01-01T00:00:00.000002+00:00'),
            endAt: new DateTimeImmutable('2026-12-31T23:59:59+00:00')
        );

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    #[DataProvider('mismatchedElementsDataProvider')]
    public function testEqualsWhenElementsAreOfDifferentKindsThenReturnsFalse(mixed $left, mixed $right): void
    {
        /** @Given an Order holding the first element */
        $order = new Order(items: [$left], number: 1);

        /** @And another Order holding the second element */
        $otherOrder = new Order(items: [$right], number: 1);

        /** @When comparing both orders */
        $areEqual = $order->equals(other: $otherOrder);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenEnumIsAValueObjectThenItsOwnEqualityDecides(): void
    {
        /** @Given an Order holding a case of an enum that is a Value Object */
        $left = new Order(items: [Severity::INFO], number: 1);

        /** @And another Order holding a case that the enum takes as equal */
        $right = new Order(items: [Severity::NOTICE], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenInheritedReadHookValuesMatchThenReturnsTrue(): void
    {
        /** @Given a BillingEmail whose get hook is private to the parent class */
        $left = new BillingEmail(address: 'ADA@example.com');

        /** @And another BillingEmail stored in lower case */
        $right = new BillingEmail(address: 'ada@example.com');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenBothNullablePropertiesAreNullThenReturnsTrue(): void
    {
        /** @Given a Profile without a nickname */
        $left = new Profile(name: 'Ada', nickname: null);

        /** @And another Profile without a nickname */
        $right = new Profile(name: 'Ada', nickname: null);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenLazyInstancesHoldTheSameStateThenReturnsTrue(): void
    {
        /** @Given a Money not initialized yet */
        $left = new ReflectionClass(Money::class)->newLazyGhost(
            static function (Money $money): void {
                $money->__construct(amount: 100, currency: Currency::BRL);
            }
        );

        /** @And another Money not initialized yet, for the same amount */
        $right = new ReflectionClass(Money::class)->newLazyGhost(
            static function (Money $money): void {
                $money->__construct(amount: 100, currency: Currency::BRL);
            }
        );

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    #[DataProvider('nativeValuesDataProvider')]
    public function testEqualsWhenNativeValuesShareTheirContentThenReturnsTrue(object $left, object $right): void
    {
        /** @Given an Order holding a native value */
        $order = new Order(items: [$left], number: 1);

        /** @And another Order holding a distinct instance with the same content */
        $otherOrder = new Order(items: [$right], number: 1);

        /** @When comparing both orders */
        $areEqual = $order->equals(other: $otherOrder);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenNestedEqualityRenamesItsArgumentThenItIsUsed(): void
    {
        /** @Given an Order holding a Nickname, whose equals names its argument differently */
        $left = new Order(items: [new Nickname(value: 'Countess')], number: 1);

        /** @And another Order holding the same Nickname */
        $right = new Order(items: [new Nickname(value: 'Countess')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenNestedEqualitySpansTwoClassesThenReturnsTrue(): void
    {
        /** @Given an Order holding a promotion code, which equals any code of its family */
        $left = new Order(items: [new PromotionCode(value: 'summer')], number: 1);

        /** @And another Order holding a voucher with the same code */
        $right = new Order(items: [new VoucherCode(value: 'summer')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenOnlyOnePropertyIsInitializedThenReturnsFalse(): void
    {
        /** @Given a Draft without a title */
        $left = new Draft();

        /** @And another Draft with a title */
        $right = Draft::titled(title: 'Terms');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenClassExtendsNativeValueThenComparesByIdentity(): void
    {
        /** @Given a timezone of a class that extends the native one */
        $timezone = new class ('UTC') extends DateTimeZone {
        };

        /** @And an Order holding that timezone */
        $left = new Order(items: [$timezone], number: 1);

        /** @And another Order holding a copy of that timezone */
        $right = new Order(items: [clone $timezone], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenClassWasAlreadyInspectedThenItsLayoutIsReused(): void
    {
        /** @Given the layouts kept per class */
        $layouts = new ReflectionProperty(ClassLayout::class, 'layouts');

        /** @And a comparison that inspects the Point class */
        new Point(latitude: 1.0, longitude: 2.0)->equals(other: new Point(latitude: 1.0, longitude: 2.0));

        /** @And the layouts kept by that comparison */
        $kept = $layouts->getValue();

        /** @When comparing two other points */
        new Point(latitude: 3.0, longitude: 4.0)->equals(other: new Point(latitude: 3.0, longitude: 4.0));

        /** @Then the same layouts are still in use */
        self::assertSame($kept, $layouts->getValue());
    }

    public function testEqualsWhenExternalObjectInstanceIsSharedThenReturnsTrue(): void
    {
        /** @Given a shared DateTimeImmutable instance */
        $moment = new DateTimeImmutable('2026-01-01T00:00:00+00:00');

        /** @And a Period spanning that moment */
        $left = new Period(startAt: $moment, endAt: $moment);

        /** @And another Period sharing the same DateTimeImmutable instance */
        $right = new Period(startAt: $moment, endAt: $moment);

        /** @When comparing both periods */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenOnlyOneNullablePropertyIsNullThenReturnsFalse(): void
    {
        /** @Given a Profile without a nickname */
        $left = new Profile(name: 'Ada', nickname: null);

        /** @And another Profile carrying a nickname */
        $right = new Profile(name: 'Ada', nickname: 'Lovelace');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenDateOverridesItsFormatThenTheMomentStillCounts(): void
    {
        /** @Given an Order holding a ShortDate, a native date that always formats itself without the hour */
        $left = new Order(items: [new ShortDate('2026-01-05T09:00:00+00:00')], number: 1);

        /** @And another Order holding a ShortDate on the same day at another hour */
        $right = new Order(items: [new ShortDate('2026-01-05T17:00:00+00:00')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    #[DataProvider('comparableElementsDataProvider')]
    public function testEqualsWhenDeclaredEqualityAcceptsItsOwnClassThenItIsUsed(object $element): void
    {
        /** @Given an Order holding an element whose equality accepts its own class */
        $left = new Order(items: [$element], number: 1);

        /** @And another Order holding a copy of that element */
        $right = new Order(items: [clone $element], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDifferentClassesShareSameShapeThenReturnsFalse(): void
    {
        /** @Given a Coordinate instance */
        $coordinate = new Coordinate(latitude: 1.0, longitude: 2.0);

        /** @And a Point instance with identical scalar state */
        $point = new Point(latitude: 1.0, longitude: 2.0);

        /** @When comparing values of different classes */
        $areEqual = $coordinate->equals(other: $point);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenInheritedPrivatePropertyMatchesThenReturnsTrue(): void
    {
        /** @Given a Passport whose number is private to the parent class */
        $left = new Passport(number: 'A1', country: 'BR');

        /** @And another Passport with the same number */
        $right = new Passport(number: 'A1', country: 'BR');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenPrivatePropertiesShareSameStateThenReturnsTrue(): void
    {
        /** @Given a PrivateMoney instance priced in BRL */
        $left = new PrivateMoney(amount: 100, currency: Currency::BRL);

        /** @And another PrivateMoney instance with identical state */
        $right = new PrivateMoney(amount: 100, currency: Currency::BRL);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenVirtualPropertyBuildsItsOwnTypeThenReturnsTrue(): void
    {
        /** @Given a Balance whose virtual property builds another Balance on each read */
        $left = new Balance(cents: 100);

        /** @And another Balance of the same amount */
        $right = new Balance(cents: 100);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDatesShareClassMomentAndTimezoneThenReturnsTrue(): void
    {
        /** @Given a Period built from one pair of dates */
        $left = new Period(
            startAt: new DateTimeImmutable('2026-01-01T00:00:00.000001+00:00'),
            endAt: new DateTimeImmutable('2026-12-31T23:59:59+00:00')
        );

        /** @And another Period built from separate dates with the same state */
        $right = new Period(
            startAt: new DateTimeImmutable('2026-01-01T00:00:00.000001+00:00'),
            endAt: new DateTimeImmutable('2026-12-31T23:59:59+00:00')
        );

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenInheritedPrivatePropertyDiffersThenReturnsFalse(): void
    {
        /** @Given a Passport whose number is private to the parent class */
        $left = new Passport(number: 'A1', country: 'BR');

        /** @And another Passport with a different number */
        $right = new Passport(number: 'B2', country: 'BR');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenLazyInstancesHoldDifferentStateThenReturnsFalse(): void
    {
        /** @Given a Money not initialized yet, for one hundred BRL */
        $left = new ReflectionClass(Money::class)->newLazyGhost(
            static function (Money $money): void {
                $money->__construct(amount: 100, currency: Currency::BRL);
            }
        );

        /** @And another Money not initialized yet, for two hundred BRL */
        $right = new ReflectionClass(Money::class)->newLazyGhost(
            static function (Money $money): void {
                $money->__construct(amount: 200, currency: Currency::BRL);
            }
        );

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenValueObjectExtendsNativeDateThenTheMomentCounts(): void
    {
        /** @Given a DueDate, which is itself a native date */
        $left = new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent');

        /** @And another DueDate one day later with the same reason */
        $right = new DueDate(moment: '2026-01-11T00:00:00+00:00', reason: 'rent');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenAssociativeArraysShareSameEntriesThenReturnsTrue(): void
    {
        /** @Given an Order indexed by SKU */
        $left = new Order(items: ['sku-a' => 1, 'sku-b' => 2], number: 1);

        /** @And another Order with the same SKU keys and values */
        $right = new Order(items: ['sku-a' => 1, 'sku-b' => 2], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenBackedEnumPropertiesShareSameCaseThenReturnsTrue(): void
    {
        /** @Given a Money instance priced in USD */
        $left = new Money(amount: 50, currency: Currency::USD);

        /** @And another Money instance priced in USD */
        $right = new Money(amount: 50, currency: Currency::USD);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenArraysAreNestedRecursivelyThenComparesElementWise(): void
    {
        /** @Given an Order with nested arrays of Money instances */
        $left = new Order(
            items: [
                [new Money(amount: 1, currency: Currency::BRL), new Money(amount: 2, currency: Currency::BRL)],
                [new Money(amount: 3, currency: Currency::USD)]
            ],
            number: 1
        );

        /** @And another Order with separately constructed nested arrays matching the same state */
        $right = new Order(
            items: [
                [new Money(amount: 1, currency: Currency::BRL), new Money(amount: 2, currency: Currency::BRL)],
                [new Money(amount: 3, currency: Currency::USD)]
            ],
            number: 1
        );

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDateHasVirtualPropertyOfItsOwnTypeThenReturnsTrue(): void
    {
        /** @Given a CalendarDay, a native date whose virtual property builds another CalendarDay */
        $left = new CalendarDay('2026-01-10T00:00:00+00:00');

        /** @And another CalendarDay on the same day */
        $right = new CalendarDay('2026-01-10T00:00:00+00:00');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenEnumDeclaresItsOwnEqualityThenTheCaseStillDecides(): void
    {
        /** @Given an Order holding the low case of an enum whose equals accepts neighboring cases */
        $left = new Order(items: [Priority::LOW], number: 1);

        /** @And another Order holding the high case */
        $right = new Order(items: [Priority::HIGH], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenHookFillsItsPropertyThenAnEarlierReadChangesNothing(): void
    {
        /** @Given an Article whose language is filled on the first read */
        $left = new Article(title: 'Terms');

        /** @And a first hash of that Article, which reads the language */
        $left->hashCode();

        /** @And another Article with the same title, whose language was never read */
        $right = new Article(title: 'Terms');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenPlainObjectIsSharedBesideEqualValuesThenReturnsTrue(): void
    {
        /** @Given an object without equality of its own */
        $plainObject = new stdClass();

        /** @And an Order holding that object and a Money */
        $left = new Order(items: [$plainObject, new Money(amount: 10, currency: Currency::BRL)], number: 1);

        /** @And another Order holding the same object and a separately constructed Money */
        $right = new Order(items: [$plainObject, new Money(amount: 10, currency: Currency::BRL)], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenAssociativeArrayHasExtraKeyOnOneSideThenReturnsFalse(): void
    {
        /** @Given an Order with two SKU entries */
        $left = new Order(items: ['sku-a' => 1, 'sku-b' => 2], number: 1);

        /** @And another Order with an additional SKU entry */
        $right = new Order(items: ['sku-a' => 1, 'sku-b' => 2, 'sku-c' => 3], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenDatesShareMomentInDifferentTimezonesThenReturnsFalse(): void
    {
        /** @Given a Period starting at midnight in UTC */
        $left = new Period(
            startAt: new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
            endAt: new DateTimeImmutable('2026-12-31T23:59:59+00:00')
        );

        /** @And another Period starting at the same moment, written three hours behind */
        $right = new Period(
            startAt: new DateTimeImmutable('2025-12-31T21:00:00-03:00'),
            endAt: new DateTimeImmutable('2026-12-31T23:59:59+00:00')
        );

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenPlainObjectDeclaresEqualityAndMatchesThenReturnsTrue(): void
    {
        /** @Given an Order holding a Weight, which declares equals and hashCode without being a Value Object */
        $left = new Order(items: [new Weight(grams: 10)], number: 1);

        /** @And another Order holding the same Weight */
        $right = new Order(items: [new Weight(grams: 10)], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenStateHoldsNotANumberThenTheInstanceStillEqualsItself(): void
    {
        /** @Given a Point whose latitude is not a number */
        $point = new Point(latitude: NAN, longitude: 0.0);

        /** @When comparing the instance against itself */
        $areEqual = $point->equals(other: $point);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenArrayElementsMixValueObjectsAndArraysThenReturnsFalse(): void
    {
        /** @Given an Order whose first item is a Money value object */
        $left = new Order(items: [new Money(amount: 1, currency: Currency::BRL)], number: 1);

        /** @And another Order whose first item is an array carrying the same shape */
        $right = new Order(items: [['amount' => 1, 'currency' => Currency::BRL]], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenMixedVisibilityPrivatePropertyDiffersThenReturnsFalse(): void
    {
        /** @Given a MixedVisibilityProfile with a specific nickname */
        $left = new MixedVisibilityProfile(name: 'Ada', nickname: 'Lovelace');

        /** @And another MixedVisibilityProfile with the same name but a different nickname */
        $right = new MixedVisibilityProfile(name: 'Ada', nickname: 'Byron');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenNestedValueObjectsCarryDifferentStateThenReturnsFalse(): void
    {
        /** @Given an Invoice totaling five hundred USD */
        $left = new Invoice(total: new Money(amount: 500, currency: Currency::USD), number: 1);

        /** @And another Invoice totaling seven hundred and fifty USD */
        $right = new Invoice(total: new Money(amount: 750, currency: Currency::USD), number: 1);

        /** @When comparing both invoices */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenPlainObjectDeclaresEqualityAndDiffersThenReturnsFalse(): void
    {
        /** @Given an Order holding a Weight */
        $left = new Order(items: [new Weight(grams: 10)], number: 1);

        /** @And another Order holding a different Weight */
        $right = new Order(items: [new Weight(grams: 20)], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenValueObjectExtendsNativeDateThenItsOwnPropertiesCount(): void
    {
        /** @Given a DueDate, which is itself a native date */
        $left = new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent');

        /** @And another DueDate on the same day with a different reason */
        $right = new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'taxes');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenArraysOfNestedValueObjectsHaveSameStateThenReturnsTrue(): void
    {
        /** @Given an Order containing two distinct Money instances */
        $left = new Order(
            items: [
                new Money(amount: 100, currency: Currency::BRL),
                new Money(amount: 200, currency: Currency::USD)
            ],
            number: 1
        );

        /** @And another Order with separately constructed Money instances matching the same state */
        $right = new Order(
            items: [
                new Money(amount: 100, currency: Currency::BRL),
                new Money(amount: 200, currency: Currency::USD)
            ],
            number: 1
        );

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenMixedVisibilityPropertiesShareSameStateThenReturnsTrue(): void
    {
        /** @Given a MixedVisibilityProfile with a name and nickname */
        $left = new MixedVisibilityProfile(name: 'Ada', nickname: 'Lovelace');

        /** @And another MixedVisibilityProfile with identical state */
        $right = new MixedVisibilityProfile(name: 'Ada', nickname: 'Lovelace');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenVirtualPropertyExposesContentOfNativeClassThenItCounts(): void
    {
        /** @Given Labels, whose virtual property exposes what the native parent class keeps hidden */
        $left = new Labels(['new']);

        /** @And other Labels with a different text */
        $right = new Labels(['used']);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenScalarArraysShareSameElementsInSameOrderThenReturnsTrue(): void
    {
        /** @Given an Order with a list of scalar items */
        $left = new Order(items: [10, 20, 30], number: 1);

        /** @And another Order with the same scalars in the same order */
        $right = new Order(items: [10, 20, 30], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenScalarArraysShareElementsInDifferentOrderThenReturnsFalse(): void
    {
        /** @Given an Order with scalar items in ascending order */
        $left = new Order(items: [10, 20, 30], number: 1);

        /** @And another Order with the same scalars in descending order */
        $right = new Order(items: [30, 20, 10], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenStaticPropertyExistsThenInstanceStateAloneGovernsEquality(): void
    {
        /** @Given a Rating instance with a specific score */
        $left = new Rating(score: 5);

        /** @And another Rating instance with the same score */
        $right = new Rating(score: 5);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true because static properties are excluded from equality */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenValueObjectExtendsNativeDateAndStateMatchesThenReturnsTrue(): void
    {
        /** @Given a DueDate, which is itself a native date */
        $left = new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent');

        /** @And another DueDate with the same day and reason */
        $right = new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent');

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenNestedValueObjectExtendsNativeDateThenItsOwnPropertiesCount(): void
    {
        /** @Given an Order holding a DueDate, which is both a Value Object and a native date */
        $left = new Order(items: [new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent')], number: 1);

        /** @And another Order holding a DueDate on the same day with a different reason */
        $right = new Order(items: [new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'taxes')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenNestedValueObjectDefinesItsOwnEqualityThenThatEqualityDecides(): void
    {
        /** @Given an Order holding a promotion code that ignores letter case */
        $left = new Order(items: [new PromotionCode(value: 'SUMMER')], number: 1);

        /** @And another Order with the same code in lower case */
        $right = new Order(items: [new PromotionCode(value: 'summer')], number: 1);

        /** @When comparing both instances */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    #[DataProvider('incomparableElementsDataProvider')]
    public function testEqualsWhenDeclaredEqualityCannotReceiveItsOwnClassThenComparesByIdentity(
        object $element
    ): void {
        /** @Given an Order holding an element whose equality cannot be used */
        $left = new Order(items: [$element], number: 1);

        /** @And another Order holding a copy of that element */
        $right = new Order(items: [clone $element], number: 1);

        /** @When comparing both orders */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is false */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenClassWasAlreadyInspectedThenItsEqualityContractIsNotInspectedAgain(): void
    {
        /** @Given an object that declares its own equality */
        $weight = new class (grams: 10) {
            public function __construct(private int $grams)
            {
            }

            public function equals(self $other): bool
            {
                return $other->grams === $this->grams;
            }

            public function hashCode(): int
            {
                return $this->grams;
            }
        };

        /** @And a record that says its class has none */
        new ReflectionProperty(EqualityContract::class, 'classes')->setValue(null, [$weight::class => false]);

        /** @When comparing two orders that hold copies of the same element */
        $areEqual = new Order(items: [$weight], number: 1)->equals(
            other: new Order(items: [clone $weight], number: 1)
        );

        /** @Then the recorded answer is used */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenNestedValueObjectsAreDistinctInstancesWithSameStateThenReturnsTrue(): void
    {
        /** @Given an Invoice with a Money total */
        $left = new Invoice(total: new Money(amount: 500, currency: Currency::USD), number: 1);

        /** @And another Invoice with a distinct Money instance carrying the same state */
        $right = new Invoice(total: new Money(amount: 500, currency: Currency::USD), number: 1);

        /** @When comparing both invoices */
        $areEqual = $left->equals(other: $right);

        /** @Then the result is true */
        self::assertTrue($areEqual);
    }

    public static function nativeValuesDataProvider(): array
    {
        return [
            'URI'      => [new Uri('https://example.com/a'), new Uri('https://example.com/a')],
            'URL'      => [new Url('https://example.com/a'), new Url('https://example.com/a')],
            'Number'   => [new Number('1.50'), new Number('1.50')],
            'Interval' => [new DateInterval('P1DT2H'), new DateInterval('P1DT2H')],
            'Timezone' => [new DateTimeZone('America/Sao_Paulo'), new DateTimeZone('America/Sao_Paulo')]
        ];
    }

    public static function comparableElementsDataProvider(): array
    {
        return [
            'Own class'                => [new Weight(grams: 10)],
            'Any value'                => [new class {
                public function equals(mixed $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Any object'               => [new class {
                public function equals(object $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'No declared type'         => [new class implements Comparable {
                #[Override]
                public function equals($other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Nullable own class'       => [new class {
                public function equals(?self $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Own class or a string'    => [new class {
                public function equals(self|string $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Optional second argument' => [new class {
                public function equals(self $other, int $scale = 0): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }]
        ];
    }

    public static function mismatchedElementsDataProvider(): array
    {
        return [
            'Array and object'              => [[], new stdClass()],
            'Object and array'              => [new stdClass(), []],
            'Integer and float'             => [1, 1.0],
            'Null and false'                => [null, false],
            'Two URIs'                      => [new Uri('https://example.com/a'), new Uri('https://example.com/b')],
            'Two URLs'                      => [new Url('https://example.com/a'), new Url('https://example.com/b')],
            'Two intervals'                 => [new DateInterval('P1D'), new DateInterval('P2D')],
            'Two timezones'                 => [new DateTimeZone('UTC'), new DateTimeZone('+00:00')],
            'Two scales of a number'        => [new Number('1.50'), new Number('1.5')],
            'Weight and distance'           => [new Weight(grams: 1), new Distance(meters: 1)],
            'Value object and plain object' => [new Point(latitude: 1.0, longitude: 1.0), new stdClass()],
            'Plain object and value object' => [new stdClass(), new Point(latitude: 1.0, longitude: 1.0)]
        ];
    }

    public static function incomparableElementsDataProvider(): array
    {
        return [
            'Only equals'               => [new class {
                public function equals(self $other): bool
                {
                    return true;
                }
            }],
            'Only hashCode'             => [new class {
                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Private equals'            => [new class {
                private function equals(self $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Static equals'             => [new class {
                public static function equals(self $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Unrelated class'           => [new class {
                public function equals(Money $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'String argument'           => [new class {
                public function equals(string $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Private hashCode'          => [new class {
                public function equals(self $other): bool
                {
                    return true;
                }

                private function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Intersection type'         => [new class {
                public function equals(Countable&Stringable $other): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'Two required arguments'    => [new class {
                public function equals(self $other, int $scale): bool
                {
                    return true;
                }

                public function hashCode(): string
                {
                    return 'same';
                }
            }],
            'hashCode with an argument' => [new class {
                public function equals(self $other): bool
                {
                    return true;
                }

                public function hashCode(string $algorithm): string
                {
                    return 'same';
                }
            }]
        ];
    }
}
