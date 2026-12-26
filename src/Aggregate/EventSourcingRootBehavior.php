<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Aggregate;

use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Exceptions\EventHandlerMethodNotFound;
use TinyBlocks\BuildingBlocks\Exceptions\EventStreamOutOfOrder;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidEventType;
use TinyBlocks\BuildingBlocks\Exceptions\NoEventHandlerRegistered;
use TinyBlocks\BuildingBlocks\Exceptions\SnapshotIdentityMismatch;
use TinyBlocks\BuildingBlocks\Internal\HiddenProperties;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

trait EventSourcingRootBehavior
{
    use AggregateRootBehavior;

    public static function blank(Identity $identity): static
    {
        $aggregate = static::createBlank(identity: $identity);
        $aggregate->aggregateVersion = AggregateVersion::initial();

        return $aggregate;
    }

    public static function reconstitute(
        iterable $records,
        Identity $identity,
        ?Snapshot $snapshot = null
    ): static {
        $isForeign = $snapshot?->belongsTo(identity: $identity) === false;

        if ($isForeign) {
            throw new SnapshotIdentityMismatch(
                identity: $identity,
                snapshot: $snapshot,
                aggregateClass: static::class
            );
        }

        $aggregate = static::blank(identity: $identity);

        if (!is_null($snapshot)) {
            $aggregate->applySnapshot(snapshot: $snapshot);
            $aggregate->aggregateVersion = $snapshot->aggregateVersion();
        }

        $current = $aggregate->aggregateVersion();

        foreach ($records as $record) {
            if (!$record->aggregateVersion->isAfter(other: $current)) {
                throw new EventStreamOutOfOrder(
                    current: $current,
                    received: $record->aggregateVersion,
                    aggregateClass: static::class
                );
            }

            $aggregate->applyEvent(record: $record);
            $current = $record->aggregateVersion;
        }

        return $aggregate;
    }

    /**
     * Records a domain event and applies it to the aggregate's state in one step.
     *
     * <p>Invoked by command methods of an event-sourced aggregate. Builds the {@see EventRecord} with the
     * next aggregate version, applies it via the registered handler or, without registered handlers, via the
     * method named <code>when</code> followed by the event's <code>eventType()</code> value, and appends the
     * record to the recorded-events collection. The aggregate version advances only after the handler accepts
     * the event, so an event whose handler throws leaves no gap, and inside the handler
     * <code>aggregateVersion()</code> is still the previous version, as it is on replay. Not part of the public
     * surface.</p>
     *
     * @param DomainEvent $event The event to record and apply.
     * @throws InvalidEventType If the event's <code>eventType()</code> does not match the required pattern.
     * @throws NoEventHandlerRegistered If handlers are registered and none is keyed by the event's class.
     * @throws EventHandlerMethodNotFound If no handlers are registered and the aggregate has no method named
     *                                    <code>when</code> followed by the event's <code>eventType()</code>.
     */
    protected function when(DomainEvent $event): void
    {
        $record = $this->buildEventRecord(event: $event);
        $this->applyEvent(record: $record);
        $this->appendRecordedEvent(record: $record);
    }

    private function applyEvent(EventRecord $record): void
    {
        $handlers = $this->eventHandlers();
        $eventClass = $record->event::class;

        if ($handlers !== []) {
            if (!array_key_exists($eventClass, $handlers)) {
                throw new NoEventHandlerRegistered(eventClass: $eventClass, aggregateClass: static::class);
            }

            $handlers[$eventClass]($record->event);
            $this->aggregateVersion = $record->aggregateVersion;
            return;
        }

        $methodName = sprintf('when%s', $record->eventType->value);

        if (!method_exists($this, $methodName)) {
            throw new EventHandlerMethodNotFound(methodName: $methodName, aggregateClass: static::class);
        }

        $this->{$methodName}($record->event);
        $this->aggregateVersion = $record->aggregateVersion;
    }

    public function eventHandlers(): array
    {
        return [];
    }

    public function snapshotState(): array
    {
        /** @var array<string, mixed> $state */
        $state = get_object_vars($this);
        unset($state['recordedEvents'], $state['aggregateVersion']);

        return [...$state, ...HiddenProperties::from(target: $this, viewer: self::class)->values()];
    }
}
