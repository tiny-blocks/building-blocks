<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final class ConcertTicket extends BaseTicket
{
    private TicketId $id;

    private string $status = 'reserved';

    public function code(): string
    {
        return $this->id->value;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function transfer(TicketId $id): void
    {
        $this->id = $id;
    }

    public function issueOffline(): void
    {
        $this->whenTicketIssued(event: new TicketIssued());
    }

    private function whenTicketIssued(TicketIssued $event): void
    {
        $this->status = $event->eventType();
    }
}
