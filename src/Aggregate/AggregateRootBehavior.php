<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Aggregate;

use TinyBlocks\BuildingBlocks\Entity\EntityBehavior;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Internal\AggregateReflection;
use TinyBlocks\BuildingBlocks\Internal\ClassName;
use TinyBlocks\Mapper\Transient;

trait AggregateRootBehavior
{
    use EntityBehavior;

    #[Transient]
    private EventRecords $recordedEvents;

    #[Transient]
    private AggregateVersion $aggregateVersion;

    protected static function createBlank(Identity $identity): static
    {
        $aggregate = AggregateReflection::instantiate(class: static::class);
        $identityName = $aggregate->identityName();
        AggregateReflection::assignProperty(
            class: property_exists($aggregate, $identityName) ? static::class : self::class,
            value: $identity,
            target: $aggregate,
            property: $identityName
        );
        $aggregate->recordedEvents = EventRecords::createFromEmpty();

        return $aggregate;
    }

    public function peekEvents(): EventRecords
    {
        $records = ($this->recordedEvents ?? EventRecords::createFromEmpty());

        return EventRecords::createFrom(elements: $records);
    }

    public function pullEvents(): EventRecords
    {
        $records = ($this->recordedEvents ?? EventRecords::createFromEmpty());
        $this->recordedEvents = EventRecords::createFromEmpty();

        return $records;
    }

    public function modelVersion(): ModelVersion
    {
        return ModelVersion::initial();
    }

    public function aggregateType(): string
    {
        return ClassName::shortName(target: static::class);
    }

    public function aggregateVersion(): AggregateVersion
    {
        return ($this->aggregateVersion ?? AggregateVersion::initial());
    }

    private function buildEventRecord(DomainEvent $event): EventRecord
    {
        return EventRecord::from(
            event: $event,
            aggregateId: $this->identity(),
            aggregateType: $this->aggregateType(),
            aggregateVersion: $this->aggregateVersion()->next()
        );
    }

    private function appendRecordedEvent(EventRecord $record): void
    {
        $this->recordedEvents = ($this->recordedEvents ?? EventRecords::createFromEmpty())->add(elements: $record);
        $this->aggregateVersion = $record->aggregateVersion;
    }
}
