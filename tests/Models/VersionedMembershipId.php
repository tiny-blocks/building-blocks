<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use JsonSerializable;
use TinyBlocks\BuildingBlocks\Entity\JsonIdentityBehavior;

final readonly class VersionedMembershipId extends MembershipId implements JsonSerializable
{
    use JsonIdentityBehavior;

    public function __construct(string $tenantId, private int $aggregateVersion)
    {
        parent::__construct(tenantId: $tenantId);
    }

    public function aggregateVersion(): int
    {
        return $this->aggregateVersion;
    }
}
