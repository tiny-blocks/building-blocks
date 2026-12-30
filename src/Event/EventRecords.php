<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Event;

use JsonException;
use JsonSerializable;
use TinyBlocks\BuildingBlocks\Internal\PortableJson;
use TinyBlocks\Collection\Collection;
use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Mapper\ElementType;

/**
 * Collection of {@see EventRecord} envelopes, in the order they were recorded.
 *
 * @extends Collection<EventRecord>
 */
#[ElementType(EventRecord::class)]
final class EventRecords extends Collection implements JsonSerializable
{
    use PortableJson;

    /**
     * Returns the EventRecords as JSON, the form <code>json_encode</code> and <code>tiny-blocks/mapper</code> write.
     *
     * @param KeyPreservation $keyPreservation Whether the keys of the collection are kept.
     * @return string The envelopes, each one keyed by property name.
     * @throws JsonException If a value cannot be written as JSON, such as a text that is not valid UTF-8.
     */
    public function toJson(KeyPreservation $keyPreservation = KeyPreservation::PRESERVE): string
    {
        $records = $keyPreservation === KeyPreservation::DISCARD ? $this->discardingKeys() : $this;

        return json_encode(
            $records->jsonSerialize(),
            (JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)
        );
    }
}
