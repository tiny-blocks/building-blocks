<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

abstract class BaseCampaign implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private string $name = 'base';

    public function __construct(protected TicketId $id)
    {
        $this->recordedEvents = EventRecords::createFromEmpty();
    }

    public function baseName(): string
    {
        return $this->name;
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->name = $snapshot->aggregateState()['name'];
    }
}
