<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;

final readonly class MoneyDeposited implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public int $amount)
    {
    }

    public function eventType(): string
    {
        return 'MoneyDeposited';
    }
}
