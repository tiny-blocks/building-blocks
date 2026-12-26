<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Entity\CompoundIdentity;
use TinyBlocks\BuildingBlocks\Entity\CompoundIdentityBehavior;

final readonly class VisitId implements CompoundIdentity
{
    use CompoundIdentityBehavior;

    public function __construct(public int $number, public AppointmentId $appointmentId)
    {
    }
}
