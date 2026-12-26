<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRootBehavior;

abstract class BaseMembership implements EventualAggregateRoot
{
    use EventualAggregateRootBehavior;

    protected function __construct(
        private readonly MembershipId $id,
        private readonly string $note,
        private readonly string $plan
    ) {
    }

    public function plan(): string
    {
        return $this->plan;
    }

    public function change(string $kind): void
    {
        $this->pushEvent(event: new MembershipChanged(kind: $kind));
    }

    public function sharedNote(): string
    {
        return $this->note;
    }
}
