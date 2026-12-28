<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Aggregate;

use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Exceptions\IncompleteAggregateState;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidEventType;
use TinyBlocks\BuildingBlocks\Internal\AggregateClass;

trait EventualAggregateRootBehavior
{
    use AggregateRootBehavior;

    public static function reconstituteStrict(
        Identity $identity,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): static {
        $aggregate = static::reconstitutePartial(
            identity: $identity,
            aggregateState: $aggregateState,
            aggregateVersion: $aggregateVersion
        );

        $missingProperties = AggregateClass::named(name: static::class)->missingFrom(target: $aggregate);

        if ($missingProperties !== []) {
            throw new IncompleteAggregateState(className: static::class, propertyNames: $missingProperties);
        }

        return $aggregate;
    }

    public static function reconstitutePartial(
        Identity $identity,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): static {
        $aggregate = static::createBlank(identity: $identity);
        AggregateClass::named(name: static::class)->hydrate(state: $aggregateState, target: $aggregate);
        $aggregate->aggregateVersion = $aggregateVersion;

        return $aggregate;
    }

    /**
     * Records a domain event on the aggregate's internal buffer.
     *
     * <p>Invoked by command methods of the aggregate after state has been mutated. Appends a fully-built
     * {@see EventRecord} carrying the next aggregate version to the recorded-events collection, then advances
     * the aggregate version. An event that cannot be recorded leaves the version unchanged. Not part of the
     * public surface: external callers must go through command methods that establish domain invariants.</p>
     *
     * @param DomainEvent $event The event to record.
     * @throws InvalidEventType If the event's <code>eventType()</code> does not match the required pattern.
     */
    protected function pushEvent(DomainEvent $event): void
    {
        $record = EventRecord::from(
            event: $event,
            aggregateId: $this->identity(),
            aggregateType: $this->aggregateType(),
            aggregateVersion: $this->aggregateVersion()->next()
        );
        $this->recordedEvents = ($this->recordedEvents ?? EventRecords::createFromEmpty())->add(elements: $record);
        $this->aggregateVersion = $record->aggregateVersion;
    }
}
