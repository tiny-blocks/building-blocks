<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Event;

use JsonSerializable;
use TinyBlocks\BuildingBlocks\Internal\PortableForm;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ElementType;

/**
 * Collection of {@see EventRecord} envelopes, in the order they were recorded.
 *
 * @extends Collection<EventRecord>
 */
#[ElementType(EventRecord::class)]
final class EventRecords extends Collection implements JsonSerializable
{
    /**
     * Returns the EventRecords as their JSON representation, the form <code>tiny-blocks/mapper</code> writes.
     *
     * <p>A UUID of <code>ramsey/uuid</code> is written as its text, while a mapper without a codec for it writes the
     * private fields of that library.</p>
     *
     * @return array<array-key, mixed> The envelopes, each one keyed by property name.
     */
    public function jsonSerialize(): array
    {
        /** @var array<array-key, mixed> $envelopes */
        $envelopes = PortableForm::of(value: $this)->value;

        return $envelopes;
    }
}
