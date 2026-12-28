<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final class CharityRaffle extends BaseRaffle
{
    public function enterForCharity(): void
    {
        $this->whenTicketIssued(event: new TicketIssued());
    }

    private function whenTicketIssued(TicketIssued $event): void
    {
        $this->entries[] = 'charity';
    }
}
