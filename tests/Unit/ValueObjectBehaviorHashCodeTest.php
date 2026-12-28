<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Vo\Unit;

use BcMath\Number;
use DateInterval;
use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;
use Test\TinyBlocks\Vo\Models\Article;
use Test\TinyBlocks\Vo\Models\Balance;
use Test\TinyBlocks\Vo\Models\BusinessDay;
use Test\TinyBlocks\Vo\Models\Coordinate;
use Test\TinyBlocks\Vo\Models\Currency;
use Test\TinyBlocks\Vo\Models\Distance;
use Test\TinyBlocks\Vo\Models\DueDate;
use Test\TinyBlocks\Vo\Models\EmailAddress;
use Test\TinyBlocks\Vo\Models\Invoice;
use Test\TinyBlocks\Vo\Models\Labels;
use Test\TinyBlocks\Vo\Models\MixedVisibilityProfile;
use Test\TinyBlocks\Vo\Models\Money;
use Test\TinyBlocks\Vo\Models\Order;
use Test\TinyBlocks\Vo\Models\Passport;
use Test\TinyBlocks\Vo\Models\Period;
use Test\TinyBlocks\Vo\Models\Point;
use Test\TinyBlocks\Vo\Models\Priority;
use Test\TinyBlocks\Vo\Models\PrivateMoney;
use Test\TinyBlocks\Vo\Models\Profile;
use Test\TinyBlocks\Vo\Models\PromotionCode;
use Test\TinyBlocks\Vo\Models\Rating;
use Test\TinyBlocks\Vo\Models\RegionalCurrency;
use Test\TinyBlocks\Vo\Models\Severity;
use Test\TinyBlocks\Vo\Models\ShortDate;
use Test\TinyBlocks\Vo\Models\Temperature;
use Test\TinyBlocks\Vo\Models\VoucherCode;
use Test\TinyBlocks\Vo\Models\Weight;
use Uri\Rfc3986\Uri;
use Uri\WhatWg\Url;

final class ValueObjectBehaviorHashCodeTest extends TestCase
{
    protected function tearDown(): void
    {
        ini_restore('serialize_precision');
    }

    public function testHashCodeWhenArrayOrderDiffersThenHashesDiffer(): void
    {
        /** @Given an Order with items in ascending order */
        $left = new Order(items: [1, 2, 3], number: 1);

        /** @And another Order with the same items in descending order */
        $right = new Order(items: [3, 2, 1], number: 1);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenReadHookValuesMatchThenHashesMatch(): void
    {
        /** @Given an EmailAddress whose get hook lowers the stored text */
        $left = new EmailAddress(address: 'ADA@example.com');

        /** @And another EmailAddress stored in lower case */
        $right = new EmailAddress(address: 'ada@example.com');

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    #[DataProvider('distinctElementsDataProvider')]
    public function testHashCodeWhenElementsAreDistinctThenHashesDiffer(mixed $left, mixed $right): void
    {
        /** @Given an Order holding the first element */
        $order = new Order(items: [$left], number: 1);

        /** @And another Order holding the second element */
        $otherOrder = new Order(items: [$right], number: 1);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $order->hashCode() !== $otherOrder->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenBackedEnumCaseDiffersThenHashesDiffer(): void
    {
        /** @Given a Money instance priced in BRL */
        $left = new Money(amount: 50, currency: Currency::BRL);

        /** @And another Money instance with the same amount priced in USD */
        $right = new Money(amount: 50, currency: Currency::USD);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenScalarPropertyDiffersThenHashesDiffer(): void
    {
        /** @Given a Money instance for one hundred BRL */
        $left = new Money(amount: 100, currency: Currency::BRL);

        /** @And another Money instance with a different amount */
        $right = new Money(amount: 200, currency: Currency::BRL);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenZerosHaveOppositeSignsThenHashesMatch(): void
    {
        /** @Given a Point at the origin */
        $left = new Point(latitude: 0.0, longitude: 0.0);

        /** @And another Point at the origin, reached through negative zero */
        $right = new Point(latitude: -0.0, longitude: 0.0);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenEnumIsAValueObjectThenItsOwnHashIsUsed(): void
    {
        /** @Given an Order holding a case of an enum that is a Value Object */
        $left = new Order(items: [Severity::INFO], number: 1);

        /** @And another Order holding a case that the enum takes as equal */
        $right = new Order(items: [Severity::NOTICE], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenPrivatePropertyDiffersThenHashesDiffer(): void
    {
        /** @Given a PrivateMoney instance for one hundred BRL */
        $left = new PrivateMoney(amount: 100, currency: Currency::BRL);

        /** @And another PrivateMoney instance with a different amount */
        $right = new PrivateMoney(amount: 200, currency: Currency::BRL);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenResourceIsClosedThenTheHashIsUnchanged(): void
    {
        /** @Given an open resource */
        $handle = tmpfile();

        /** @And an Order holding that resource */
        $order = new Order(items: [$handle], number: 1);

        /** @And the hash taken while it is open */
        $hashCode = $order->hashCode();

        /** @When the resource is closed */
        is_resource($handle) && fclose($handle);

        /** @Then the hash stays the same */
        self::assertSame($hashCode, $order->hashCode());
    }

    public function testHashCodeWhenInstancesAreEqualByEqualsThenHashesMatch(): void
    {
        /** @Given a Money instance priced in BRL */
        $left = new Money(amount: 100, currency: Currency::BRL);

        /** @And another Money instance equal by equals */
        $right = new Money(amount: 100, currency: Currency::BRL);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenDateDeclaresItsOwnEqualityThenHashesMatch(): void
    {
        /** @Given an Order holding a BusinessDay, a native date whose own equality ignores the hour */
        $left = new Order(items: [new BusinessDay('2026-01-05T09:00:00+00:00')], number: 1);

        /** @And another Order holding the same day at another hour */
        $right = new Order(items: [new BusinessDay('2026-01-05T17:00:00+00:00')], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenScalarArrayElementDiffersThenHashesDiffer(): void
    {
        /** @Given an Order with a single scalar item */
        $left = new Order(items: [10], number: 1);

        /** @And another Order with a different scalar item */
        $right = new Order(items: [20], number: 1);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenOwnHashIsZeroOfOppositeSignsThenHashesMatch(): void
    {
        /** @Given an Order holding a Temperature, whose own hash is a float, at zero */
        $left = new Order(items: [new Temperature(celsius: 0.0)], number: 1);

        /** @And another Order holding a Temperature at negative zero */
        $right = new Order(items: [new Temperature(celsius: -0.0)], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    #[DataProvider('nativeValuesDataProvider')]
    public function testHashCodeWhenNativeValuesShareTheirContentThenHashesMatch(object $left, object $right): void
    {
        /** @Given an Order holding a native value */
        $order = new Order(items: [$left], number: 1);

        /** @And another Order holding a distinct instance with the same content */
        $otherOrder = new Order(items: [$right], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $order->hashCode() === $otherOrder->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenNestedEqualitySpansTwoClassesThenHashesMatch(): void
    {
        /** @Given an Order holding a promotion code, which equals any code of its family */
        $left = new Order(items: [new PromotionCode(value: 'summer')], number: 1);

        /** @And another Order holding a voucher with the same code */
        $right = new Order(items: [new VoucherCode(value: 'summer')], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenNestedValueObjectStateDiffersThenHashesDiffer(): void
    {
        /** @Given an Invoice for five hundred USD */
        $left = new Invoice(total: new Money(amount: 500, currency: Currency::USD), number: 1);

        /** @And another Invoice carrying a different Money total */
        $right = new Invoice(total: new Money(amount: 750, currency: Currency::USD), number: 1);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenDifferentClassesShareSameShapeThenHashesDiffer(): void
    {
        /** @Given a Coordinate instance */
        $coordinate = new Coordinate(latitude: 10.0, longitude: 20.0);

        /** @And a Point instance with identical scalar state */
        $point = new Point(latitude: 10.0, longitude: 20.0);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $coordinate->hashCode() !== $point->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenHookFillsItsPropertyThenHashesAreDeterministic(): void
    {
        /** @Given an Article whose language is filled on the first read */
        $article = new Article(title: 'Terms');

        /** @When invoked twice */
        $first = $article->hashCode();
        $second = $article->hashCode();

        /** @Then both invocations return the same value */
        self::assertSame($first, $second);
    }

    public function testHashCodeWhenPrivatePropertiesShareSameStateThenHashesMatch(): void
    {
        /** @Given a PrivateMoney instance priced in BRL */
        $left = new PrivateMoney(amount: 100, currency: Currency::BRL);

        /** @And another PrivateMoney instance with identical state */
        $right = new PrivateMoney(amount: 100, currency: Currency::BRL);

        /** @When computing the hash of both instances */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then both hashes match */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenVirtualPropertyBuildsItsOwnTypeThenHashesMatch(): void
    {
        /** @Given a Balance whose virtual property builds another Balance on each read */
        $left = new Balance(cents: 100);

        /** @And another Balance of the same amount */
        $right = new Balance(cents: 100);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenBothOrdersHoldTheSamePlainObjectThenHashesMatch(): void
    {
        /** @Given an object without equality of its own */
        $plainObject = new stdClass();

        /** @And an Order holding that object */
        $left = new Order(items: [$plainObject], number: 1);

        /** @And another Order holding the same object */
        $right = new Order(items: [$plainObject], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenDatesShareClassMomentAndTimezoneThenHashesMatch(): void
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

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenInheritedPrivatePropertyDiffersThenHashesDiffer(): void
    {
        /** @Given a Passport whose number is private to the parent class */
        $left = new Passport(number: 'A1', country: 'BR');

        /** @And another Passport with a different number */
        $right = new Passport(number: 'B2', country: 'BR');

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenLazyInstancesHoldDifferentStateThenHashesDiffer(): void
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

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenValueObjectExtendsNativeDateThenTheMomentCounts(): void
    {
        /** @Given a DueDate, which is itself a native date */
        $left = new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent');

        /** @And another DueDate one day later with the same reason */
        $right = new DueDate(moment: '2026-01-11T00:00:00+00:00', reason: 'rent');

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenFloatPrecisionIsReducedThenCloseFloatsStillDiffer(): void
    {
        /** @Given a runtime that writes floats with three digits */
        ini_set('serialize_precision', '3');

        /** @And a Point with seven decimal places */
        $left = new Point(latitude: 1.1234567, longitude: 0.0);

        /** @And another Point that differs in the last place */
        $right = new Point(latitude: 1.1234568, longitude: 0.0);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenPlainObjectsAreReleasedThenEveryHashIsStillDistinct(): void
    {
        /** @Given one hundred orders, each holding an object released before the next one exists */
        $hashCodes = array_map(
            static fn(): string => new Order(items: [new stdClass()], number: 1)->hashCode(),
            range(1, 100)
        );

        /** @When counting the distinct hashes */
        $distinctHashCodes = count(array_unique($hashCodes));

        /** @Then no hash was given to two objects */
        self::assertSame(100, $distinctHashCodes);
    }

    public function testHashCodeWhenInvokedTwiceOnSameInstanceThenHashesAreDeterministic(): void
    {
        /** @Given a Money instance */
        $money = new Money(amount: 250, currency: Currency::EUR);

        /** @When invoked twice */
        $first = $money->hashCode();
        $second = $money->hashCode();

        /** @Then both invocations return the same hash */
        self::assertSame($first, $second);
    }

    public function testHashCodeWhenNestedValueObjectDefinesItsOwnHashThenThatHashIsUsed(): void
    {
        /** @Given an Order holding a promotion code that ignores letter case */
        $left = new Order(items: [new PromotionCode(value: 'SUMMER')], number: 1);

        /** @And another Order with the same code in lower case */
        $right = new Order(items: [new PromotionCode(value: 'summer')], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenNullablePropertyDiffersFromPopulatedThenHashesDiffer(): void
    {
        /** @Given a Profile without a nickname */
        $left = new Profile(name: 'Ada', nickname: null);

        /** @And another Profile carrying a nickname */
        $right = new Profile(name: 'Ada', nickname: 'Lovelace');

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenNullablePropertyIsNullInBothInstancesThenHashesMatch(): void
    {
        /** @Given a Profile without a nickname */
        $left = new Profile(name: 'Ada', nickname: null);

        /** @And another Profile without a nickname */
        $right = new Profile(name: 'Ada', nickname: null);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenPlainObjectDeclaresEqualityAndMatchesThenHashesMatch(): void
    {
        /** @Given an Order holding a Weight, which declares equals and hashCode without being a Value Object */
        $left = new Order(items: [new Weight(grams: 10)], number: 1);

        /** @And another Order holding the same Weight */
        $right = new Order(items: [new Weight(grams: 10)], number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenArrayOfNestedValueObjectsCarriesSameStateThenHashesMatch(): void
    {
        /** @Given an Order containing distinct Money instances */
        $left = new Order(
            items: [
                new Money(amount: 10, currency: Currency::BRL),
                new Money(amount: 20, currency: Currency::USD)
            ],
            number: 1
        );

        /** @And another Order with separately constructed Money instances matching the same state */
        $right = new Order(
            items: [
                new Money(amount: 10, currency: Currency::BRL),
                new Money(amount: 20, currency: Currency::USD)
            ],
            number: 1
        );

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenMixedVisibilityPropertiesDifferOnPrivateThenHashesDiffer(): void
    {
        /** @Given a MixedVisibilityProfile with a specific nickname */
        $left = new MixedVisibilityProfile(name: 'Ada', nickname: 'Lovelace');

        /** @And another MixedVisibilityProfile with the same name but a different nickname */
        $right = new MixedVisibilityProfile(name: 'Ada', nickname: 'Byron');

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenVirtualPropertyExposesContentOfNativeClassThenHashesDiffer(): void
    {
        /** @Given Labels, whose virtual property exposes what the native parent class keeps hidden */
        $left = new Labels(['new']);

        /** @And other Labels with a different text */
        $right = new Labels(['used']);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenAnotherInstanceIsCreatedThenStaticStateDoesNotChangeTheHash(): void
    {
        /** @Given a Rating, whose class counts its instances in a static property */
        $rating = new Rating(score: 5);

        /** @And the hash of that Rating */
        $hashCode = $rating->hashCode();

        /** @When another Rating is created */
        $otherRating = new Rating(score: 5);

        /** @Then both ratings share the hash taken before */
        self::assertSame([$hashCode, $hashCode], [$rating->hashCode(), $otherRating->hashCode()]);
    }

    public function testHashCodeWhenNestedValueObjectExtendsNativeDateThenItsOwnPropertiesCount(): void
    {
        /** @Given an Order holding a DueDate, which is both a Value Object and a native date */
        $left = new Order(items: [new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'rent')], number: 1);

        /** @And another Order holding a DueDate on the same day with a different reason */
        $right = new Order(items: [new DueDate(moment: '2026-01-10T00:00:00+00:00', reason: 'taxes')], number: 1);

        /** @When checking whether both hashes differ */
        $haveDifferentHashes = $left->hashCode() !== $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveDifferentHashes);
    }

    public function testHashCodeWhenNestedValueObjectsAreDistinctInstancesWithSameStateThenHashesMatch(): void
    {
        /** @Given an Invoice with a Money total */
        $left = new Invoice(total: new Money(amount: 99, currency: Currency::USD), number: 1);

        /** @And another Invoice with a separately constructed Money carrying the same state */
        $right = new Invoice(total: new Money(amount: 99, currency: Currency::USD), number: 1);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
    }

    public function testHashCodeWhenBackedEnumPropertiesShareSameCaseInDistinctInstancesThenHashesMatch(): void
    {
        /** @Given a Money instance priced in USD */
        $left = new Money(amount: 75, currency: Currency::USD);

        /** @And another distinct Money instance priced in USD */
        $right = new Money(amount: 75, currency: Currency::USD);

        /** @When checking whether both hashes match */
        $haveSameHash = $left->hashCode() === $right->hashCode();

        /** @Then the result is true */
        self::assertTrue($haveSameHash);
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

    public static function distinctElementsDataProvider(): array
    {
        return [
            'Zero and tiny float'                    => [0.0, 1.0e-300],
            'Null and its name'                      => [null, 'NULL'],
            'Integer and float'                      => [1, 1.0],
            'Integer and string'                     => [1, '1'],
            'Integer and boolean'                    => [1, true],
            'Two open resources'                     => [fopen('php://memory', 'r'), fopen('php://memory', 'r')],
            'Array keys that quote values'           => [['a' => 'x', 'b' => 'y'], ["a='x';b" => 'y']],
            'Nested and flat array'                  => [[['a']], ['a']],
            'Dates one microsecond apart'            => [
                new DateTimeImmutable('2026-01-01T00:00:00.000001+00:00'),
                new DateTimeImmutable('2026-01-01T00:00:00.000002+00:00')
            ],
            'Dates in different timezones'           => [
                new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
                new DateTimeImmutable('2025-12-31T21:00:00-03:00')
            ],
            'Dates of different classes'             => [
                new DateTimeImmutable('2026-01-01T00:00:00+00:00'),
                new DateTime('2026-01-01T00:00:00+00:00')
            ],
            'Enums that declare the same hash'       => [Priority::LOW, Priority::HIGH],
            'Enums that share a case name'           => [Currency::BRL, RegionalCurrency::BRL],
            'URIs with different paths'              => [
                new Uri('https://example.com/a'),
                new Uri('https://example.com/b')
            ],
            'URLs with different paths'              => [
                new Url('https://example.com/a'),
                new Url('https://example.com/b')
            ],
            'URI and URL of the same text'           => [
                new Uri('https://example.com/a'),
                new Url('https://example.com/a')
            ],
            'Intervals of different lengths'         => [new DateInterval('P1D'), new DateInterval('P2D')],
            'Timezones with different names'         => [new DateTimeZone('UTC'), new DateTimeZone('+00:00')],
            'Numbers with different scales'          => [new Number('1.50'), new Number('1.5')],
            'Dates that format themselves alike'     => [
                new ShortDate('2026-01-05T09:00:00+00:00'),
                new ShortDate('2026-01-05T17:00:00+00:00')
            ],
            'Different weights'                      => [new Weight(grams: 1), new Weight(grams: 2)],
            'Weight and distance of the same number' => [new Weight(grams: 1), new Distance(meters: 1)],
            'Float and a code that spells its bytes' => [1.5, new PromotionCode(value: pack('E', 1.5))]
        ];
    }
}
