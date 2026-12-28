<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use Ramsey\Uuid\UuidInterface;
use TinyBlocks\BuildingBlocks\Entity\CompoundIdentity;
use TinyBlocks\BuildingBlocks\Entity\CompoundIdentityBehavior;

final readonly class DepotParcelId implements CompoundIdentity
{
    use CompoundIdentityBehavior;

    public function __construct(public string $depot, public UuidInterface $parcel)
    {
    }
}
