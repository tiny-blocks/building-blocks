<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;

final readonly class ParcelWeighed implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $depot, public float $kilograms)
    {
    }

    public function eventType(): string
    {
        return 'ParcelWeighed';
    }
}
