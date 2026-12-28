<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRootBehavior;
use TinyBlocks\BuildingBlocks\Event\EventRecord;

final class Ballot implements EventualAggregateRoot
{
    use EventualAggregateRootBehavior;

    private TicketId $id;

    private array $remarks = [];

    public function issue(): void
    {
        $this->pushEvent(event: new TicketIssued());
    }

    public function applyEvent(object $record): void
    {
        $this->remarks[] = $record::class;
    }

    public function buildEventRecord(string $remark): void
    {
        $this->remarks[] = $remark;
    }

    public function appendRecordedEvent(EventRecord $record): void
    {
        $this->remarks[] = $record->aggregateType;
    }
}
