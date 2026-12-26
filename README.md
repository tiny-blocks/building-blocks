# Building Blocks

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/building-blocks/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Identities](#identities)
    + [Aggregates](#aggregates)
    + [Domain events](#domain-events)
    + [Reloading an aggregate](#reloading-an-aggregate)
    + [Integration events](#integration-events)
    + [Event sourcing](#event-sourcing)
    + [Snapshots](#snapshots)
    + [Upcasting](#upcasting)
    + [Value types](#value-types)
    + [JSON](#json)
    + [Exceptions](#exceptions)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Building Blocks provides the tactical patterns of Domain-Driven Design as PHP interfaces and traits: identities,
entities, aggregates, domain events, integration events, snapshots, and upcasters.

It does not persist or publish anything. Your repositories store the aggregates and their events. To write the events to
a database table in the same transaction as the aggregate, use
[tiny-blocks/outbox](https://github.com/tiny-blocks/outbox).

## Installation

```bash
composer require tiny-blocks/building-blocks
```

## How to use

Each aggregate implements one of three interfaces and uses the trait of the same name:

| Interface               | Trait                           | Use it when                                                     |
|-------------------------|---------------------------------|-----------------------------------------------------------------|
| `AggregateRoot`         | `AggregateRootBehavior`         | The aggregate has state and no events.                          |
| `EventualAggregateRoot` | `EventualAggregateRootBehavior` | The state is stored, and the events are published as a result.  |
| `EventSourcingRoot`     | `EventSourcingRootBehavior`     | Only the events are stored, and the state is rebuilt from them. |

### Identities

An identity is a value object that identifies an entity. Use `SingleIdentity` for one field and `CompoundIdentity` for
several.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Entity\CompoundIdentity;
use TinyBlocks\BuildingBlocks\Entity\CompoundIdentityBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;

final readonly class OrderId implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final readonly class AppointmentId implements CompoundIdentity
{
    use CompoundIdentityBehavior;

    public function __construct(public string $tenantId, public int $practitionerId)
    {
    }
}

$orderId = new OrderId(value: 'ord-1');
$orderId->identityValue();                           # ord-1
$orderId->equals(other: new OrderId(value: 'ord-1')); # true

$appointmentId = new AppointmentId(tenantId: 'tenant-1', practitionerId: 42);
$appointmentId->identityValue(); # ['tenantId' => 'tenant-1', 'practitionerId' => 42]
```

### Aggregates

An aggregate is the entity that guards a group of objects. `AggregateRootBehavior` gives it the comparison by identity,
a type name, and two versions.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\AggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateRootBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;

final readonly class UserId implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final class User implements AggregateRoot
{
    use AggregateRootBehavior;

    public function __construct(private UserId $id, public string $email)
    {
    }
}

$user = new User(id: new UserId(value: 'usr-1'), email: 'old@example.com');
$sameUser = new User(id: new UserId(value: 'usr-1'), email: 'new@example.com');

$user->identityValue();                                   # usr-1
$user->sameIdentityOf(other: $sameUser);                  # true
$user->identityEquals(other: new UserId(value: 'usr-2')); # false
```

| Method                                             | Returns                                                          |
|----------------------------------------------------|------------------------------------------------------------------|
| `identity()`, `identityName()`                     | The identity object, and the name of the property that holds it. |
| `identityValue()`                                  | The raw value of the identity.                                   |
| `identityEquals(other:)`, `sameIdentityOf(other:)` | Whether an identity, or another entity, has the same identity.   |
| `aggregateType()`                                  | The short class name, such as `User`.                            |
| `aggregateVersion()`                               | The number of the last recorded event, starting at `0`.          |
| `modelVersion()`                                   | The version of the aggregate schema, `0` unless you override it. |

* The identity is read from the property `id`. For another name, override `identityProperty()`. A name that does not
  exist raises `MissingIdentityProperty`.
* `aggregateVersion()` is meant for optimistic locking. The library does not check it against the database: your
  repository has to refuse the write when the stored version is not the expected one.
* An entity inside an aggregate, which needs no version or type, implements `Entity` and uses `EntityBehavior`.

### Domain events

A domain event is a fact that happened in the domain, and it carries only the data of that fact. An
`EventualAggregateRoot` records it with `pushEvent()`, inside its own methods. The event waits in a buffer until the
repository takes it with `pullEvents()`.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRootBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;

final readonly class OrderId implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final readonly class OrderPlaced implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $item)
    {
    }

    public function eventType(): string
    {
        return 'OrderPlaced';
    }
}

final class Order implements EventualAggregateRoot
{
    use EventualAggregateRootBehavior;

    private function __construct(private OrderId $id, private string $item)
    {
    }

    public static function place(OrderId $id, string $item): Order
    {
        $order = new Order(id: $id, item: $item);
        $order->pushEvent(event: new OrderPlaced(item: $item));

        return $order;
    }
}

$orderId = new OrderId(value: 'ord-1');
$order = Order::place(id: $orderId, item: 'book');

foreach ($order->pullEvents() as $record) {
    echo $record->eventType->value;        # OrderPlaced
    echo $record->aggregateType;           # Order
    echo $record->aggregateVersion->value; # 1
}

$order->pullEvents()->count(); # 0
```

| Method         | Default in `DomainEventBehavior`          | Override it to                                         |
|----------------|-------------------------------------------|--------------------------------------------------------|
| `eventType()`  | None, every event declares it.            | Name the event.                                        |
| `revision()`   | `1`                                       | Mark a change in the fields of the event.              |
| `occurredAt()` | `null`, the moment the event is recorded. | Use an instant given by the caller.                    |

`eventType()` is stored with the event, so keep it stable when you rename the class. It starts with an uppercase letter
and has only ASCII letters and digits, at least two characters, or `InvalidEventType` is raised.

* `pullEvents()` returns the events and clears the buffer. `peekEvents()` returns a copy and keeps the buffer, which is
  useful in tests.
* Store the state and the events in the same transaction, or a failure between the two writes loses one of them.
* After a save or a rollback, load the aggregate again. `pullEvents()` does not return the same events twice.

An `EventRecord` has the public properties `id`, `event`, `revision`, `eventType`, `occurredAt`, `aggregateId`,
`aggregateType`, and `aggregateVersion`. `EventRecords` is the collection of them.

### Reloading an aggregate

`reconstituteStrict()` builds an `EventualAggregateRoot` from a stored row, without calling its constructor. The next
event continues from the given version. With the `Order` and the `$orderId` of the previous example, and
`TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion`:

```php
$state = ['item' => 'book'];
$version = AggregateVersion::of(value: 7);
$order = Order::reconstituteStrict(identity: $orderId, aggregateState: $state, aggregateVersion: $version);
```

* The keys of `aggregateState` are property names. A key that matches no property is ignored.
* A property left without a value raises `IncompleteAggregateState`. One that has a default value is never reported.
* `reconstitutePartial()` takes the same arguments and skips that check.
* An override of `reconstitutePartial()` must keep the parameter names, and set `recordedEvents` to
  `EventRecords::createFromEmpty()` when it creates the instance itself.

### Integration events

A domain event is internal and changes with the model. An `IntegrationEvent` is the public contract that other systems
read. An `IntegrationEventTranslator` turns the first into the second, so a change in the model does not break the
consumers.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Event\IntegrationEvent;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventBehavior;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventRecord;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventTranslator;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventTranslators;

final readonly class OrderId implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final readonly class OrderPlaced implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $item)
    {
    }

    public function eventType(): string
    {
        return 'OrderPlaced';
    }
}

final readonly class PurchaseReceived implements IntegrationEvent
{
    use IntegrationEventBehavior;

    public function __construct(public string $product)
    {
    }
}

final readonly class OrderPlacedTranslator implements IntegrationEventTranslator
{
    public function supports(EventRecord $record): bool
    {
        return $record->event instanceof OrderPlaced;
    }

    public function translate(EventRecord $record): IntegrationEvent
    {
        return new PurchaseReceived(product: $record->event->item);
    }
}

# An aggregate builds this record. Build it by hand only in tests and in consumers.
$record = EventRecord::from(
    event: new OrderPlaced(item: 'book'),
    aggregateId: new OrderId(value: 'ord-1'),
    aggregateType: 'Order',
    aggregateVersion: AggregateVersion::first()
);

$translators = IntegrationEventTranslators::createFrom(elements: [new OrderPlacedTranslator()]);
$translator = $translators->findFor(record: $record);

if (!is_null($translator)) {
    $public = IntegrationEventRecord::from(
        eventRecord: $record,
        integrationEvent: $translator->translate(record: $record)
    );

    echo $public->eventType->value; # PurchaseReceived
    echo $public->revision->value;  # 1
}
```

* `findFor()` returns the first translator that supports the record, or `null` when the event is internal.
* The event type is the short class name of the integration event, so renaming the class changes the contract.
* `IntegrationEventRecord` keeps the `id` of the original record, which consumers can use to ignore a repeated event.
* Override `revision()` when the public fields change.
* `EventRecord::from()` also accepts `id` and `occurredAt`. They default to a new version 7 UUID, and to the
  `occurredAt()` of the event or the current moment.

### Event sourcing

An `EventSourcingRoot` changes only through events. `when()` applies an event to the state and records it. The handler
is the method named `when` followed by the `eventType()` of the event.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final readonly class CartId implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final readonly class ProductAdded implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $productId)
    {
    }

    public function eventType(): string
    {
        return 'ProductAdded';
    }
}

final class Cart implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private CartId $id;
    private(set) array $productIds = [];

    public function addProduct(string $productId): void
    {
        $this->when(event: new ProductAdded(productId: $productId));
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->productIds = $snapshot->aggregateState()['productIds'];
    }

    protected function whenProductAdded(ProductAdded $event): void
    {
        $this->productIds[] = $event->productId;
    }
}

$cartId = new CartId(value: 'cart-1');

$cart = Cart::blank(identity: $cartId);
$cart->addProduct(productId: 'prod-1');
$cart->addProduct(productId: 'prod-2');

# Store these records, and read them back in the order of the aggregate version.
$records = $cart->pullEvents();

$reloaded = Cart::reconstitute(records: $records, identity: $cartId);
$reloaded->productIds;                # ['prod-1', 'prod-2']
$reloaded->aggregateVersion()->value; # 2
```

* `blank()` and `reconstitute()` do not call the constructor. All the state comes from events or from a snapshot.
* Keep validation in the public method, before `when()`. A handler runs again each time the events are replayed.
* An event whose handler throws is not recorded. A missing handler method raises `EventHandlerMethodNotFound`.
* `reconstitute()` raises `EventStreamOutOfOrder` for a record that is repeated or out of order. It accepts a gap between
  two versions.
* To choose the handler names, return `[ProductAdded::class => $this->onProductAdded(...)]` from `eventHandlers()`. A map
  that is not empty replaces the naming convention, and an event that is not in it raises `NoEventHandlerRegistered`.

### Snapshots

A snapshot keeps the state of an event-sourced aggregate at one version, so that a reload replays only the later events.
A `Snapshotter` takes it and hands it to your `persist()` method.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;
use TinyBlocks\BuildingBlocks\Snapshot\SnapshotEvery;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshotter;
use TinyBlocks\BuildingBlocks\Snapshot\SnapshotterBehavior;

final readonly class CounterId implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final readonly class Incremented implements DomainEvent
{
    use DomainEventBehavior;

    public function eventType(): string
    {
        return 'Incremented';
    }
}

final class Counter implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    private CounterId $id;
    private(set) int $total = 0;

    public function increment(): void
    {
        $this->when(event: new Incremented());
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->total = $snapshot->aggregateState()['total'];
    }

    protected function whenIncremented(): void
    {
        $this->total++;
    }
}

final class InMemorySnapshotter implements Snapshotter
{
    use SnapshotterBehavior;

    private(set) ?Snapshot $latest = null;

    protected function persist(Snapshot $snapshot): void
    {
        $this->latest = $snapshot;
    }
}

$counterId = new CounterId(value: 'counter-1');
$snapshotter = new InMemorySnapshotter();

$counter = Counter::blank(identity: $counterId);
$counter->increment();
$counter->increment();

# Decide before pullEvents(), while the events are still in the buffer.
if (SnapshotEvery::events(count: 2)->shouldSnapshot(aggregate: $counter)) {
    $snapshotter->take(aggregate: $counter);
}

$counter->pullEvents();
$counter->increment();

# Only the events recorded after the snapshot.
$laterRecords = $counter->pullEvents();

$reloaded = Counter::reconstitute(
    records: $laterRecords,
    identity: $counterId,
    snapshot: $snapshotter->latest
);

$reloaded->total;                     # 3
$reloaded->aggregateVersion()->value; # 3
```

| Method of `Snapshot`                                                                        | Purpose                                     |
|---------------------------------------------------------------------------------------------|---------------------------------------------|
| `fromAggregate(aggregate:)`                                                                 | Takes the snapshot without a `Snapshotter`. |
| `restore(aggregateType:, createdAt:, aggregateId:, aggregateState:, aggregateVersion:)`     | Rebuilds it from the stored fields.         |
| `aggregateType()`, `createdAt()`, `aggregateId()`, `aggregateState()`, `aggregateVersion()` | Read the fields to store.                   |
| `belongsTo(identity:)`                                                                      | Whether it was taken from that identity.    |

* A record that the snapshot already includes raises `EventStreamOutOfOrder`.
* A snapshot of another identity raises `SnapshotIdentityMismatch`. Store the value of `aggregateId()` as it is, not
  another form of it, such as the bytes of a UUID.
* By default `snapshotState()` returns every property, the identity and the private ones included. Override it to leave
  out secrets and services such as a logger.
* The state holds the values as they are, objects included. `applySnapshot()` has to rebuild them when your store
  returns another form.

A condition decides when to take a snapshot:

| Condition                       | Takes a snapshot                                                       |
|---------------------------------|------------------------------------------------------------------------|
| `SnapshotEvery::events(count:)` | Every `count` events. A count below `1` raises `InvalidSnapshotCount`. |
| `SnapshotNever::create()`       | Never.                                                                 |
| Your own `SnapshotCondition`    | When `shouldSnapshot(aggregate:)` returns `true`.                      |

Ask `SnapshotEvery` before `pullEvents()`. After it, a multiple of `count` crossed in the middle of several events is
missed.

### Upcasting

An upcaster converts the stored payload of an old event revision to the next one, before you build the event object.
The stored data does not change.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Event\EventType;
use TinyBlocks\BuildingBlocks\Event\Revision;
use TinyBlocks\BuildingBlocks\Upcast\IntermediateEvent;
use TinyBlocks\BuildingBlocks\Upcast\SingleUpcasterBehavior;
use TinyBlocks\BuildingBlocks\Upcast\Upcaster;
use TinyBlocks\BuildingBlocks\Upcast\Upcasters;

final class ProductAddedQuantityUpcaster implements Upcaster
{
    use SingleUpcasterBehavior;

    private const string EXPECTED_EVENT_TYPE = 'ProductAdded';
    private const int FROM_REVISION = 1;
    private const int TO_REVISION = 2;

    protected function rewrite(array $payload): array
    {
        return [...$payload, 'quantity' => 1];
    }
}

$upcasters = Upcasters::createFrom(elements: [new ProductAddedQuantityUpcaster()]);

$event = $upcasters->chain(event: IntermediateEvent::from(
    type: EventType::fromString(value: 'ProductAdded'),
    revision: Revision::of(value: 1),
    serializedEvent: ['productId' => 'prod-1']
));

$event->revision->value; # 2
$event->serializedEvent; # ['productId' => 'prod-1', 'quantity' => 1]
```

* `chain()` goes through the upcasters once, in the given order. Register revision 1 to 2 before 2 to 3.
* An event of another type or revision passes unchanged.
* Without the trait, implement `upcast(event:)` and return a copy made with `withSerializedEvent()` and
  `withRevision()`.
* `DefaultValues::get()` returns an empty value for each of `int`, `bool`, `array`, `float`, and `string`, to fill a new
  field.

### Value types

These types are immutable, and `equals()` compares them by value.

| Type               | Create it with                                                | Read it with                 | An invalid value raises              |
|--------------------|---------------------------------------------------------------|------------------------------|--------------------------------------|
| `Uuid`             | `generateV7()`, `from()`, `fromV7()`                          | `toString()`                 | `InvalidUuid`                        |
| `Utc`              | `now()`, `fromIso8601()`, `fromInstant()`                     | `toIso8601()`, `toInstant()` | `InvalidUtc`                         |
| `EventType`        | `fromString()`, `fromDomainEvent()`, `fromIntegrationEvent()` | `value`                      | `InvalidEventType`                   |
| `Revision`         | `initial()` (`1`), `of()`                                     | `value`                      | `InvalidRevision`, below `1`         |
| `ModelVersion`     | `initial()` (`0`), `of()`                                     | `value`                      | `InvalidModelVersion`, below `0`     |
| `AggregateVersion` | `initial()` (`0`), `first()` (`1`), `of()`, `next()`          | `value`                      | `InvalidAggregateVersion`, below `0` |

`Utc` converts any offset to UTC and keeps the microseconds. `fromInstant()` and `toInstant()` exchange it with the
`Instant` of [tiny-blocks/time](https://github.com/tiny-blocks/time). The last three types are ordered:

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Utc;

$current = AggregateVersion::of(value: 5);
$current->isAfter(other: AggregateVersion::first());  # true
$current->isBefore(other: AggregateVersion::first()); # false

$utc = Utc::fromIso8601(value: '2026-02-17T07:30:00-03:00');
$utc->toIso8601(); # 2026-02-17T10:30:00.000000+00:00
```

### JSON

`json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), installed with this library, write the
same form.

| Type                                           | JSON                                                   |
|------------------------------------------------|--------------------------------------------------------|
| `Uuid`, `EventType`                            | Text.                                                  |
| `Utc`                                          | ISO 8601 text, with microseconds.                      |
| `Revision`, `ModelVersion`, `AggregateVersion` | Integer.                                               |
| `EventRecords`                                 | A list with one object per record, the event included. |

* The event is written with **every property, the private ones included**. Mark with `TinyBlocks\Mapper\Transient` what
  must stay out, such as a secret. An event with a single property becomes the value of that property.
* An identity of yours is written as its value, or as an object when it is compound, if it implements
  `JsonSerializable` and uses `JsonIdentityBehavior`.

### Exceptions

All of them are in `TinyBlocks\BuildingBlocks\Exceptions`.

| Exception                                                | Extends                    |
|----------------------------------------------------------|----------------------------|
| Those whose name starts with `Invalid`                   | `InvalidArgumentException` |
| `EventHandlerMethodNotFound`, `NoEventHandlerRegistered` | `LogicException`           |
| The others                                               | `RuntimeException`         |

## FAQ

### 01. What is the difference between AggregateVersion and ModelVersion?

`AggregateVersion` counts the events of one instance and serves to detect concurrent writes. `ModelVersion` is the
version of the class, the same for all instances, and tells migration code which shape the stored state has.

### 02. Can one aggregate be both EventualAggregateRoot and EventSourcingRoot?

No. In the first the stored state is the source of truth, and in the second the events are. Choose one per aggregate.
Different aggregates of the same application can use different styles.

### 03. Should a domain event carry the aggregate identity, its type, or its version?

No. The `EventRecord` already carries them. Add an identity to the event only when it is part of the fact, such as the
identity of another aggregate.

### 04. Can I send a domain event to other systems without a translator?

You should not. Every change in the internal event would change what the consumers receive. Write the translator even
when both events have the same fields.

### 05. Do the events work with a PSR-14 dispatcher?

Yes. PSR-14 accepts any object as an event, so pass `$record->event` to the dispatcher.

## License

**Building Blocks** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
