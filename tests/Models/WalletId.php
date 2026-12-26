<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use JsonSerializable;
use TinyBlocks\BuildingBlocks\Entity\JsonIdentityBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\BuildingBlocks\Uuid;

final readonly class WalletId implements SingleIdentity, JsonSerializable
{
    use SingleIdentityBehavior;
    use JsonIdentityBehavior;

    public function __construct(private Uuid $value)
    {
    }
}
