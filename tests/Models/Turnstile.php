<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final class Turnstile implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private TurnstileId $id;

    private array $history = [];

    public function push(): void
    {
        $this->when(event: new TurnstilePushed());
    }

    public function history(): array
    {
        return $this->history;
    }

    public function insertCoin(): void
    {
        $this->when(event: new CoinInserted());
    }

    public function aggregateType(): string
    {
        return 'Gate';
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->history = $snapshot->aggregateState()['history'];
    }

    public function eventHandlers(): array
    {
        $isUnlocked = array_last($this->history) === 'unlocked';

        return [
            CoinInserted::class    => fn(): string => $this->history[] = 'unlocked',
            TurnstilePushed::class => fn(): string => $this->history[] = $isUnlocked ? 'entered' : 'refused'
        ];
    }
}
