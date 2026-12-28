<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Aggregate;

use ReflectionClass;
use TinyBlocks\BuildingBlocks\Entity\EntityBehavior;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Internal\ClassName;
use TinyBlocks\BuildingBlocks\Internal\IdentityProperty;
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
        $aggregate = new ReflectionClass(objectOrClass: static::class)->newInstanceWithoutConstructor();
        IdentityProperty::named(name: $aggregate->identityName(), class: static::class, viewer: self::class)
            ->assign(entity: $aggregate, identity: $identity);
        $aggregate->recordedEvents = EventRecords::createFromEmpty();

        return $aggregate;
    }

    public function peekEvents(): EventRecords
    {
        return ($this->recordedEvents ?? EventRecords::createFromEmpty());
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

    /**
     * Returns the version that the aggregate had before the events still in the buffer.
     *
     * <p>That is the version it was loaded with, or <code>0</code> for a new aggregate. Read it before
     * <code>pullEvents()</code>: once the buffer is empty, it is the same as <code>aggregateVersion()</code>.</p>
     *
     * @return AggregateVersion The version to compare with the stored one when the aggregate is saved.
     */
    public function loadedVersion(): AggregateVersion
    {
        return AggregateVersion::of(value: ($this->aggregateVersion()->value - $this->peekEvents()->count()));
    }

    public function aggregateVersion(): AggregateVersion
    {
        return ($this->aggregateVersion ?? AggregateVersion::initial());
    }
}
