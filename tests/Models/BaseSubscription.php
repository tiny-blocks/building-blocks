<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

abstract class BaseSubscription implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    protected CartId $id;

    private string $currency = 'EUR';

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->currency = $snapshot->aggregateState()['currency'];
    }

    public function billingCurrency(): string
    {
        return $this->currency;
    }
}
