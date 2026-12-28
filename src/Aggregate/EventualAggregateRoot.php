<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Aggregate;

use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Exceptions\IncompleteAggregateState;
use TinyBlocks\BuildingBlocks\Exceptions\MissingIdentityProperty;

/**
 * Aggregate root variant that records domain events for eventual publication via transactional outbox.
 *
 * <p>State is persisted as the source of truth. Events are emitted as side effects and delivered
 * at-least-once to external consumers. After persisting the aggregate state, the repository drains the
 * recorded-events buffer with <code>pullEvents()</code>, which returns the events and clears the buffer, so a
 * second save of the same instance does not re-emit the events already drained. <code>peekEvents()</code> is the
 * non-destructive counterpart: it returns the events for inspection and leaves the buffer untouched.</p>
 *
 * <p>An instance models a single unit of work. Once its events have been drained and persisted, reload from
 * the repository before operating on the same logical aggregate again rather than reusing the drained
 * instance.</p>
 *
 * <p>Sibling of {@see EventSourcingRoot}, not a parent. Outbox and event sourcing are mutually exclusive
 * persistence strategies: an aggregate either persists its state and emits events as side effects, or
 * persists only its events as the source of truth.</p>
 *
 * @see Vaughn Vernon, <em>Implementing Domain-Driven Design</em> (Addison-Wesley, 2013), Chapter 8
 *      "Domain Events".
 * @see Chris Richardson, <em>Microservices Patterns</em> (Manning, 2018), Chapter 3, "Transactional Outbox".
 */
interface EventualAggregateRoot extends AggregateRoot
{
    /**
     * Reconstitutes the aggregate and verifies every property was initialized.
     *
     * <p>Strict variant of {@see reconstitutePartial()}. It delegates to <code>reconstitutePartial</code>,
     * honoring any override, then checks by reflection that hydration left no declared property
     * uninitialized, including the private properties of parent classes. Properties that carry a default value,
     * and untyped properties, are always initialized by PHP and so are never flagged.</p>
     *
     * @param Identity $identity The aggregate's identity.
     * @param array<string, mixed> $aggregateState Map of property name to value. Unknown keys are ignored.
     * @param AggregateVersion $aggregateVersion The version to restore. Emitted events advance from this value.
     * @return static The reconstituted aggregate, with every property guaranteed initialized.
     * @throws IncompleteAggregateState If hydration left any property uninitialized.
     * @throws MissingIdentityProperty When the property referenced by <code>identityProperty()</code> does not exist.
     */
    public static function reconstituteStrict(
        Identity $identity,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): static;

    /**
     * Reconstitutes the aggregate from persisted state without verifying completeness.
     *
     * <p>Default factory for state-based aggregates. Used by repositories that load aggregate state from
     * external storage (a relational row, a document, an in-memory cache) and need an instance ready to
     * emit further events from the correct aggregate version. The default implementation provided by
     * {@see EventualAggregateRootBehavior} hydrates state properties by reflection from the
     * <code>$aggregateState</code> map, including the private properties of parent classes.</p>
     *
     * <p>When a private property has the same name in more than one class, the plain name goes to the class being
     * reconstituted, and the property of a parent class is reached with the key
     * <code>Fully\Qualified\Class::name</code>. The completeness check of {@see reconstituteStrict()} names it the
     * same way.</p>
     *
     * <p>The set hooks of the properties run, in the order of the keys, so a hook must accept a value that was
     * already stored.</p>
     *
     * <p>Aggregates may override this factory to customize the hydration. The override keeps the declared
     * parameter names, because {@see reconstituteStrict()} calls it with named arguments
     * (<code>identity:</code>, <code>aggregateState:</code>, <code>aggregateVersion:</code>) and a renamed
     * parameter fails with an unknown named parameter error. The identity type must remain
     * <code>Identity</code> per LSP rules on static methods. Concrete identity types can be enforced inside
     * the override via <code>instanceof</code>. An override that builds the instance itself also initializes
     * the recorded-events buffer, since {@see reconstituteStrict()} flags every uninitialized property.</p>
     *
     * @param Identity $identity The aggregate's identity.
     * @param array<string, mixed> $aggregateState Map of property name to value. Unknown keys are ignored.
     * @param AggregateVersion $aggregateVersion The version to restore. Emitted events advance from this value.
     * @return static The reconstituted aggregate.
     * @throws MissingIdentityProperty When the property referenced by <code>identityProperty()</code> does not exist.
     */
    public static function reconstitutePartial(
        Identity $identity,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): static;

    /**
     * Returns the recorded events without clearing the buffer.
     *
     * <p>The collection is immutable, and the buffer is left intact for a later {@see pullEvents()} to drain.</p>
     *
     * @return EventRecords The recorded events, in the order they were recorded.
     */
    public function peekEvents(): EventRecords;

    /**
     * Returns the recorded events and clears the internal buffer.
     *
     * <p>Drains the buffer in a single step: the returned collection holds every event recorded since the
     * last drain, and a subsequent call returns an empty collection until new events are recorded.</p>
     *
     * @return EventRecords The events recorded since the last drain.
     */
    public function pullEvents(): EventRecords;
}
