<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\Identity;

final class TrialMembership extends BaseMembership
{
    public static function reconstitutePartial(
        Identity $identity,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): static {
        return new TrialMembership(
            id: new VersionedMembershipId(tenantId: 'trial', aggregateVersion: $aggregateVersion->value),
            note: 'trial',
            plan: 'trial'
        );
    }
}
