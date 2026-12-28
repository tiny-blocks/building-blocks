<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final readonly class RegionalMembershipId extends MembershipId
{
    public function __construct(private string $region, private string $country, string $tenantId)
    {
        parent::__construct(tenantId: $tenantId);
    }

    public function address(): string
    {
        return sprintf('%s, %s', $this->region, $this->country);
    }
}
