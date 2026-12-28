<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use Ramsey\Uuid\UuidInterface;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;

final readonly class ParcelScanned implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $depot, public UuidInterface $parcel)
    {
    }

    public function eventType(): string
    {
        return 'ParcelScanned';
    }
}
