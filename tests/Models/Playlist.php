<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final class Playlist implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    public string $kind { get => Playlist::class; }

    public function __construct(private PlaylistId $id, public string $title { get => ucfirst($this->title); })
    {
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->title = $snapshot->aggregateState()['title'];
    }
}
