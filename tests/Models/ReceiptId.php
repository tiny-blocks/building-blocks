<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use JsonSerializable;
use TinyBlocks\BuildingBlocks\Entity\JsonIdentityBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\UuidV7IdentityBehavior;

final class ReceiptId implements SingleIdentity, JsonSerializable
{
    use UuidV7IdentityBehavior;
    use JsonIdentityBehavior;
}
