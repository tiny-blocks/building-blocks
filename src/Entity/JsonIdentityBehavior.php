<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Entity;

use JsonException;
use TinyBlocks\BuildingBlocks\Internal\PortableJson;

/**
 * Writes an {@see Identity} as JSON, for identities that also implement <code>JsonSerializable</code>.
 *
 * <p>An identity with one property is written as its value, and one with several properties as an object keyed
 * by property name, whatever their visibility. That is the form <code>tiny-blocks/mapper</code> writes.</p>
 *
 * <p>When the only property is typed by an interface, such as <code>TinyBlocks\Uuid\Uuid</code>, the identity is
 * still an object with the name of the property.</p>
 *
 * <p>Kept apart from {@see SingleIdentityBehavior} and {@see CompoundIdentityBehavior}, so an identity that
 * already gets <code>toJson()</code> or <code>jsonSerialize()</code> from another trait is not affected.</p>
 */
trait JsonIdentityBehavior
{
    use PortableJson;

    /**
     * Returns the identity as JSON, the form <code>json_encode</code> writes.
     *
     * @return string The value of a single-property identity, or its fields keyed by property name.
     * @throws JsonException If a value cannot be written as JSON, such as a text that is not valid UTF-8.
     */
    public function toJson(): string
    {
        return json_encode($this->jsonSerialize(), JSON_THROW_ON_ERROR);
    }
}
