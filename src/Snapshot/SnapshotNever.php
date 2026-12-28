<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Snapshot;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;

/**
 * Takes no snapshot, for aggregates whose stream stays short.
 */
final readonly class SnapshotNever implements SnapshotCondition
{
    private function __construct()
    {
    }

    /**
     * Creates a SnapshotNever condition that never triggers a snapshot.
     *
     * @return SnapshotNever The created condition.
     */
    public static function create(): SnapshotNever
    {
        return new SnapshotNever();
    }

    public function shouldSnapshot(EventSourcingRoot $aggregate): bool
    {
        return false;
    }
}
