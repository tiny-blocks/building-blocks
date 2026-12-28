<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final class SeasonPass extends BasePass
{
    public function __construct(private readonly TicketId $id, TicketId $ticketId)
    {
        parent::__construct(id: $ticketId);
    }

    public function seasonCode(): string
    {
        return $this->id->value;
    }
}
