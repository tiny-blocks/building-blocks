<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

abstract class BaseTicket implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    public function issue(): void
    {
        $this->when(event: new TicketIssued());
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
    }
}
