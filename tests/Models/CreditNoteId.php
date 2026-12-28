<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\UuidV7IdentityBehavior;

final readonly class CreditNoteId implements SingleIdentity
{
    use UuidV7IdentityBehavior;
}
