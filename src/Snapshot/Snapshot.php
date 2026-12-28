<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Snapshot;

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Internal\PortableForm;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * The state of an event-sourced aggregate at one version, stored so that a replay does not start from the first event.
 */
final readonly class Snapshot implements ValueObject
{
    use ValueObjectBehavior;

    private function __construct(
        public string $aggregateType,
        public Utc $createdAt,
        public mixed $aggregateId,
        public array $aggregateState,
        public AggregateVersion $aggregateVersion
    ) {
    }

    /**
     * Creates a Snapshot from the persisted fields.
     *
     * @param string $aggregateType The short class name of the aggregate.
     * @param Utc $createdAt The instant the snapshot was taken.
     * @param mixed $aggregateId The aggregate identity raw value.
     * @param array<string, mixed> $aggregateState The captured aggregate state keyed by property name.
     * @param AggregateVersion $aggregateVersion The aggregate version captured with the snapshot.
     * @return Snapshot The restored snapshot instance.
     */
    public static function restore(
        string $aggregateType,
        Utc $createdAt,
        mixed $aggregateId,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): Snapshot {
        return new Snapshot(
            aggregateType: $aggregateType,
            createdAt: $createdAt,
            aggregateId: $aggregateId,
            aggregateState: $aggregateState,
            aggregateVersion: $aggregateVersion
        );
    }

    /**
     * Creates a Snapshot from the current state of the given aggregate.
     *
     * @param EventSourcingRoot $aggregate The aggregate to snapshot.
     * @return Snapshot The captured snapshot.
     */
    public static function fromAggregate(EventSourcingRoot $aggregate): Snapshot
    {
        return new Snapshot(
            aggregateType: $aggregate->aggregateType(),
            createdAt: Utc::now(),
            aggregateId: $aggregate->identityValue(),
            aggregateState: $aggregate->snapshotState(),
            aggregateVersion: $aggregate->aggregateVersion()
        );
    }

    /**
     * Tells whether this snapshot was taken from the aggregate with the given identity.
     *
     * <p>Values are compared by their text, so an identifier that a store returns as <code>'42'</code> matches
     * the integer <code>42</code>. A UUID matches in any letter case, with or without hyphens, and as its 16
     * bytes. A compound identity is compared field by field, in any order, nested values included. A field that
     * is missing or null on one of the sides, or that is a single value on one side and a compound one on the
     * other, proves nothing and is not compared.</p>
     *
     * @param Identity $identity The identity to compare against.
     * @return bool True unless a field of the captured identity value differs from the given identity.
     */
    public function belongsTo(Identity $identity): bool
    {
        return !PortableForm::of(value: $this->aggregateId)
            ->contradicts(other: PortableForm::of(value: $identity->identityValue()));
    }

    /**
     * Returns the creation timestamp.
     *
     * @return Utc The instant the snapshot was taken.
     */
    public function createdAt(): Utc
    {
        return $this->createdAt;
    }

    /**
     * Returns the aggregate identity raw value.
     *
     * @return mixed The identity value captured with the snapshot.
     */
    public function aggregateId(): mixed
    {
        return $this->aggregateId;
    }

    /**
     * Returns the aggregate type.
     *
     * @return string The short class name of the snapshotted aggregate.
     */
    public function aggregateType(): string
    {
        return $this->aggregateType;
    }

    /**
     * Returns the aggregate state as an associative array.
     *
     * @return array<string, mixed> The captured state keyed by property name.
     */
    public function aggregateState(): array
    {
        return $this->aggregateState;
    }

    /**
     * Returns the aggregate version.
     *
     * @return AggregateVersion The aggregate version captured with the snapshot.
     */
    public function aggregateVersion(): AggregateVersion
    {
        return $this->aggregateVersion;
    }
}
