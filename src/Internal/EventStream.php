<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Exceptions\EventStreamIdentityMismatch;
use TinyBlocks\BuildingBlocks\Exceptions\EventStreamOutOfOrder;

final readonly class EventStream
{
    private function __construct(
        private Identity $identity,
        private string $aggregateClass,
        private StreamIdentity $streamIdentity
    ) {
    }

    public static function of(Identity $identity, string $aggregateClass): EventStream
    {
        return new EventStream(
            identity: $identity,
            aggregateClass: $aggregateClass,
            streamIdentity: StreamIdentity::of(identity: $identity)
        );
    }

    public function admit(EventRecord $record, AggregateVersion $current): void
    {
        $aggregateId = $record->aggregateId;

        if ($aggregateId !== $this->identity && $this->streamIdentity->differsFrom(other: $aggregateId)) {
            throw new EventStreamIdentityMismatch(
                record: $record,
                identity: $this->identity,
                aggregateClass: $this->aggregateClass
            );
        }

        if (!$record->aggregateVersion->isAfter(other: $current)) {
            throw new EventStreamOutOfOrder(
                current: $current,
                received: $record->aggregateVersion,
                aggregateClass: $this->aggregateClass
            );
        }
    }
}
