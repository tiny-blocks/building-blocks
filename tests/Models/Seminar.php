<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final class Seminar implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private TicketId $id;

    private int $seats = 1;

    public function seats(): int
    {
        return $this->seats;
    }

    public function applySnapshot(Snapshot $taken): void
    {
        $this->seats = $taken->aggregateState()['seats'];
    }
}
