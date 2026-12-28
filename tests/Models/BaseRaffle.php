<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

abstract class BaseRaffle implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    protected TicketId $id;

    protected array $entries = [];

    public function enter(): void
    {
        $this->when(event: new TicketIssued());
    }

    public function entries(): array
    {
        return $this->entries;
    }

    public function enterOffline(): void
    {
        $this->whenTicketIssued(event: new TicketIssued());
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->entries = $snapshot->aggregateState()['entries'];
    }

    private function whenTicketIssued(TicketIssued $event): void
    {
        $this->entries[] = 'base';
    }
}
