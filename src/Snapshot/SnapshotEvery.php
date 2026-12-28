<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Snapshot;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidSnapshotCount;

/**
 * Takes a snapshot each time the version of the aggregate reaches a multiple of a number of events.
 */
final readonly class SnapshotEvery implements SnapshotCondition
{
    private function __construct(private int $count)
    {
        if ($count < 1) {
            throw new InvalidSnapshotCount(count: $count);
        }
    }

    /**
     * Creates a SnapshotEvery condition that triggers every N events.
     *
     * <p>Ask it once per unit of work, before <code>pullEvents()</code>. It holds when the events still in the
     * buffer reached or crossed a multiple of N, whatever their number. Once the buffer is drained, it can only
     * tell whether the current version is an exact multiple of N, so a multiple crossed by a command that
     * recorded several events is missed.</p>
     *
     * @param int $count The number of events between snapshots. Must be at least 1.
     * @return SnapshotEvery The created condition.
     * @throws InvalidSnapshotCount If the count is less than 1.
     */
    public static function events(int $count): SnapshotEvery
    {
        return new SnapshotEvery(count: $count);
    }

    public function shouldSnapshot(EventSourcingRoot $aggregate): bool
    {
        $current = $aggregate->aggregateVersion()->value;
        $pending = $aggregate->peekEvents()->count();

        if ($pending === 0) {
            return $current > 0 && ($current % $this->count) === 0;
        }

        return intdiv($current, $this->count) > intdiv(($current - $pending), $this->count);
    }
}
