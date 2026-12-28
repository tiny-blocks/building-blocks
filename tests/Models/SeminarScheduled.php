<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;

final readonly class SeminarScheduled implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public Period $period, public Instant $announcedAt)
    {
    }

    public function eventType(): string
    {
        return 'SeminarScheduled';
    }
}
