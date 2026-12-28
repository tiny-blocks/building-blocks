<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Entity\Entity;
use TinyBlocks\BuildingBlocks\Entity\EntityBehavior;

abstract class BasePass implements Entity
{
    use EntityBehavior;

    public function __construct(private readonly TicketId $id)
    {
    }

    public function ticketCode(): string
    {
        return $this->id->value;
    }
}
