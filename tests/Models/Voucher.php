<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final class Voucher implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private TicketId $id;

    private string $status = 'reserved';

    private array $remarks = [];

    public function issue(): void
    {
        $this->when(event: new TicketIssued());
    }

    public function status(): string
    {
        return $this->status;
    }

    public function applyEvent(object $record): void
    {
        $this->remarks[] = $record::class;
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->status = $snapshot->aggregateState()['status'];
    }

    public function buildEventRecord(string $remark): void
    {
        $this->remarks[] = $remark;
    }

    protected function whenTicketIssued(TicketIssued $event): void
    {
        $this->status = 'issued';
    }

    public function appendRecordedEvent(EventRecord $record): void
    {
        $this->remarks[] = $record->aggregateType;
    }
}
