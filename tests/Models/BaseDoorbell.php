<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

abstract class BaseDoorbell implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    protected TicketId $id;

    private int $rings = 0;

    public function ring(): void
    {
        $this->when(event: new DoorbellRung());
    }

    public function rings(): int
    {
        return $this->rings;
    }

    private function countRing(DoorbellRung $event): void
    {
        $this->rings++;
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->rings = $snapshot->aggregateState()['rings'];
    }

    public function eventHandlers(): array
    {
        return [DoorbellRung::class => [$this, 'countRing']];
    }
}
