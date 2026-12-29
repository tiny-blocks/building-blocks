<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Event;

use Random\RandomException;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Uuid\Uuid;
use TinyBlocks\Uuid\UuidV7;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * The envelope of a domain event, with its id, its moment, and the version of the aggregate that recorded it.
 */
final readonly class EventRecord implements ValueObject
{
    use ValueObjectBehavior;

    private function __construct(
        public Uuid $id,
        public DomainEvent $event,
        public Revision $revision,
        public EventType $eventType,
        public Utc $occurredAt,
        public Identity $aggregateId,
        public string $aggregateType,
        public AggregateVersion $aggregateVersion
    ) {
    }

    /**
     * Creates an EventRecord from a domain event and its required envelope fields.
     *
     * @param DomainEvent $event The event being recorded.
     * @param Identity $aggregateId The aggregate identity that produced the event.
     * @param string $aggregateType The short class name of the aggregate.
     * @param AggregateVersion $aggregateVersion The aggregate version assigned to this envelope.
     * @param Uuid|null $id Optional explicit identifier. Defaults to a new {@see UuidV7}.
     * @param Utc|null $occurredAt Optional explicit occurrence timestamp. Defaults to the instant the event
     *                             carries ({@see DomainEvent::occurredAt}), then to now.
     * @return EventRecord The constructed envelope.
     * @throws RandomException If no identifier is given and the system has no source of random bytes.
     */
    public static function from(
        DomainEvent $event,
        Identity $aggregateId,
        string $aggregateType,
        AggregateVersion $aggregateVersion,
        ?Uuid $id = null,
        ?Utc $occurredAt = null
    ): EventRecord {
        return new EventRecord(
            id: ($id ?? UuidV7::generate()),
            event: $event,
            revision: $event->revision(),
            eventType: EventType::fromDomainEvent(event: $event),
            occurredAt: ($occurredAt ?? $event->occurredAt() ?? Utc::now()),
            aggregateId: $aggregateId,
            aggregateType: $aggregateType,
            aggregateVersion: $aggregateVersion
        );
    }
}
