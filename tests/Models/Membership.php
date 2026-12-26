<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final class Membership extends BaseMembership
{
    private string $note;

    public static function join(MembershipId $id, string $note, string $plan): Membership
    {
        $membership = new Membership(id: $id, note: $note, plan: $plan);
        $membership->note = $note;

        return $membership;
    }

    public function note(): string
    {
        return $this->note;
    }
}
