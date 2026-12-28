<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use JsonSerializable;
use Ramsey\Uuid\UuidInterface;
use TinyBlocks\BuildingBlocks\Entity\JsonIdentityBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;

final readonly class ParcelId implements SingleIdentity, JsonSerializable
{
    use SingleIdentityBehavior;
    use JsonIdentityBehavior;

    public function __construct(private UuidInterface $value)
    {
    }
}
