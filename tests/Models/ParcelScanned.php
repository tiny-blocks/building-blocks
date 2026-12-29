<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;
use TinyBlocks\Uuid\Uuid;

final readonly class ParcelScanned implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $depot, public Uuid $parcel)
    {
    }

    public function eventType(): string
    {
        return 'ParcelScanned';
    }
}
