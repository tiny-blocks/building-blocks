<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Entity;

use TinyBlocks\BuildingBlocks\Internal\PortableForm;

/**
 * Writes an {@see Identity} as JSON, for identities that also implement <code>JsonSerializable</code>.
 *
 * <p>An identity with one property is written as its value, and one with several properties as an object keyed
 * by property name, whatever their visibility. That is the form <code>tiny-blocks/mapper</code> writes.</p>
 *
 * <p>A UUID of <code>ramsey/uuid</code> is written as its text, while a mapper without a codec for it writes the
 * private fields of that library. When the only property is typed by an interface, such as <code>UuidInterface</code>,
 * the identity is still an object with the name of the property.</p>
 *
 * <p>Kept apart from {@see SingleIdentityBehavior} and {@see CompoundIdentityBehavior}, so an identity that
 * already gets <code>jsonSerialize()</code> from a parent class or from another trait is not affected.</p>
 */
trait JsonIdentityBehavior
{
    /**
     * Returns the identity as its JSON representation, the form <code>tiny-blocks/mapper</code> writes.
     *
     * @return mixed The value of a single-property identity, or its fields keyed by property name.
     */
    public function jsonSerialize(): mixed
    {
        return PortableForm::of(value: $this)->value;
    }
}
