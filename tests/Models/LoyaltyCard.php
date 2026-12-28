<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final class LoyaltyCard implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private const int BONUS_THRESHOLD = 100;

    private LoyaltyCardId $id;

    private int $points = 0;

    public function earn(int $points): void
    {
        $this->when(event: new PointsEarned(points: $points));
    }

    public function close(): void
    {
        $this->when(event: new CardClosed());
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->points = $snapshot->aggregateState()['points'];
    }

    protected function whenCardClosed(CardClosed $event): void
    {
        $this->points = 0;
        $this->pullEvents();
    }

    protected function whenBonusGranted(BonusGranted $event): void
    {
        $this->points += self::BONUS_THRESHOLD;
    }

    protected function whenPointsEarned(PointsEarned $event): void
    {
        $this->points += $event->points;

        if ($event->points >= self::BONUS_THRESHOLD) {
            $this->when(event: new BonusGranted());
        }
    }
}
