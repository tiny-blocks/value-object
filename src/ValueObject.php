<?php

declare(strict_types=1);

namespace TinyBlocks\Vo;

/**
 * A Value Object is an immutable type that is only distinguishable by the state of its properties, that is,
 * unlike an entity, which has a unique identifier and remains distinct even if its properties are
 * identical, VOs with the same properties can be considered the same.
 *
 * <p>Recommended usage: declare implementations as <code>readonly class</code> (PHP 8.2+) to enforce the
 * immutability contract at the language level. Mutable properties violate Value Object semantics even when
 * <code>equals</code> and <code>hashCode</code> still function.</p>
 *
 * <p><code>{@see ValueObjectBehavior}</code> implements both operations over the whole state of the instance:
 * every non-static property counts, whatever its visibility, including the private properties of parent
 * classes. A property with a <code>get</code> hook counts by the value that the hook returns. A virtual property
 * stores nothing and does not count, except in a class that extends a native class other than the native dates,
 * where it may be the only view of the content that the native class keeps hidden.</p>
 *
 * @see http://martinfowler.com/bliki/ValueObject.html
 */
interface ValueObject
{
    /**
     * Tells whether this Value Object holds the same state as another.
     *
     * <p>Equality is structural and recursive. Two Value Objects are equal when they are the same instance, or
     * when they share the same concrete class and every paired property is equal:</p>
     *
     * <ul>
     * <li>Scalars and <code>null</code> compare by strict value.</li>
     * <li>Arrays compare by keys in the same order, with values compared recursively.</li>
     * <li>Enums compare by case.</li>
     * <li>Nested Value Objects delegate to their own <code>equals</code>.</li>
     * <li>Other objects of the same class that declare public <code>equals</code> and <code>hashCode</code>
     * methods delegate to that <code>equals</code>.</li>
     * <li>Dates compare by class, moment (up to the microsecond) and timezone. State added by a subclass of the
     * native dates counts only when that subclass declares its own <code>equals</code> and
     * <code>hashCode</code>.</li>
     * <li>Native numbers (<code>BcMath\Number</code>), timezones, intervals and URIs (<code>Uri\Rfc3986\Uri</code>
     * and <code>Uri\WhatWg\Url</code>) compare by class and content. A subclass of one of them compares by
     * instance identity.</li>
     * <li>Any other object compares by instance identity. Wrap it in a dedicated Value Object when value
     * semantics are desired.</li>
     * </ul>
     *
     * @param ValueObject $other The Value Object to compare against.
     * @return bool True when both Value Objects hold the same structural state, false otherwise.
     */
    public function equals(ValueObject $other): bool;

    /**
     * Returns a deterministic hash derived from the Value Object's structural state.
     *
     * <p>The contract pairs with <code>{@see ValueObject::equals}</code>: when <code>$a->equals($b)</code>
     * holds, <code>$a->hashCode() === $b->hashCode()</code> also holds. Repeated calls on the same instance
     * return the same hash within a single process. Stability across library versions is not guaranteed.</p>
     *
     * <p>Two different Value Objects can have the same hash too, so a match found by hash is confirmed with
     * <code>{@see ValueObject::equals}</code>.</p>
     *
     * <p>A property compared by instance identity contributes a random token bound to that instance. No other
     * object ever receives the same token, even after the instance is released, so the hash of a Value Object
     * that holds one is meaningful only while that instance is alive.</p>
     *
     * @return string The structural hash of this Value Object.
     */
    public function hashCode(): string;
}
