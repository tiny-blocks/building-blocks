# Building Blocks

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/building-blocks/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [Identities](#identities)
        - [SingleIdentity](#singleidentity)
        - [CompoundIdentity](#compoundidentity)
        - [UuidV7IdentityBehavior](#uuidv7identitybehavior)
    + [Entities](#entities)
        - [identityProperty](#identityproperty)
        - [identity, identityName, and identityValue](#identity-identityname-and-identityvalue)
        - [sameIdentityOf and identityEquals](#sameidentityof-and-identityequals)
    + [Aggregates](#aggregates)
        - [Choosing the interface](#choosing-the-interface)
        - [aggregateType](#aggregatetype)
        - [aggregateVersion](#aggregateversion)
        - [modelVersion](#modelversion)
    + [Domain events](#domain-events)
        - [eventType](#eventtype)
        - [revision](#revision)
        - [occurredAt](#occurredat)
    + [Recording events](#recording-events)
        - [pushEvent](#pushevent)
        - [pullEvents](#pullevents)
        - [peekEvents](#peekevents)
        - [EventRecord](#eventrecord)
    + [Reloading an aggregate](#reloading-an-aggregate)
        - [reconstituteStrict](#reconstitutestrict)
        - [reconstitutePartial](#reconstitutepartial)
    + [Integration events](#integration-events)
        - [IntegrationEvent](#integrationevent)
        - [IntegrationEventTranslator](#integrationeventtranslator)
        - [findFor](#findfor)
        - [IntegrationEventRecord](#integrationeventrecord)
    + [Event sourcing](#event-sourcing)
        - [when](#when)
        - [eventHandlers](#eventhandlers)
        - [blank](#blank)
        - [reconstitute](#reconstitute)
    + [Snapshots](#snapshots)
        - [Snapshot](#snapshot)
        - [snapshotState and applySnapshot](#snapshotstate-and-applysnapshot)
        - [belongsTo](#belongsto)
        - [Snapshotter](#snapshotter)
        - [SnapshotCondition](#snapshotcondition)
    + [Upcasting](#upcasting)
        - [SingleUpcasterBehavior](#singleupcasterbehavior)
        - [chain](#chain)
        - [upcast](#upcast)
        - [DefaultValues](#defaultvalues)
    + [Value types](#value-types)
        - [Uuid](#uuid)
        - [Utc](#utc)
        - [AggregateVersion, ModelVersion, and Revision](#aggregateversion-modelversion-and-revision)
    + [JSON](#json)
        - [Written forms](#written-forms)
        - [JsonIdentityBehavior](#jsonidentitybehavior)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

Provides the tactical patterns of Domain-Driven Design as PHP interfaces and traits: identities, entities, aggregates,
domain events, integration events, event sourcing, snapshots, and upcasters.

It does not persist or publish anything. Your repositories store the aggregates and their events. To write the events to
a database table in the same transaction as the aggregate, use
[tiny-blocks/outbox](https://github.com/tiny-blocks/outbox).

## Installation

```bash
composer require tiny-blocks/building-blocks
```

## How to use

An aggregate implements an interface and uses the trait of the same name with the suffix `Behavior`. Here an order
records an event when it is placed, and is later rebuilt from its stored state.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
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

    private function __construct(private OrderId $id, private(set) string $item)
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

# The repository stores the state of the order and these records in one transaction.
$records = $order->pullEvents();
$records->first()->eventType->value; # OrderPlaced

# Later, it rebuilds the order from the stored state.
$order = Order::reconstituteStrict(
    identity: $orderId,
    aggregateState: ['item' => 'book'],
    aggregateVersion: AggregateVersion::of(value: 1)
);
$order->item; # book
```

The short examples below use the same imports, classes, and variables.

### Identities

An identity is a [value object](https://github.com/tiny-blocks/value-object) that identifies an entity, so `equals`
compares it by value. These types are in `TinyBlocks\BuildingBlocks\Entity`.

#### SingleIdentity

An identity with one field, such as a text, an integer, or a [Uuid](#uuid). `identityValue` returns that field. Use the
`Uuid` of this library, because an object of another package, such as `ramsey/uuid`, is compared by instance, and two
identities with the same value would be different.

```php
$orderId->identityValue();                           # ord-1
$orderId->equals(other: new OrderId(value: 'ord-1')); # true
```

#### CompoundIdentity

An identity with several fields. `identityValue` returns all of them, keyed by property name.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Entity\CompoundIdentity;
use TinyBlocks\BuildingBlocks\Entity\CompoundIdentityBehavior;

final readonly class AppointmentId implements CompoundIdentity
{
    use CompoundIdentityBehavior;

    public function __construct(public string $tenantId, public int $practitionerId)
    {
    }
}

$appointmentId = new AppointmentId(tenantId: 'tenant-1', practitionerId: 42);
$appointmentId->identityValue(); # ['tenantId' => 'tenant-1', 'practitionerId' => 42]
```

#### UuidV7IdentityBehavior

Gives a `SingleIdentity` that is a version 7 [Uuid](#uuid) its `from` and `generate`. `identityValue` returns the text.
Add [JsonIdentityBehavior](#jsonidentitybehavior) to write it in JSON.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\UuidV7IdentityBehavior;

final readonly class InvoiceId implements SingleIdentity
{
    use UuidV7IdentityBehavior;
}

$invoiceId = InvoiceId::from(value: '0190B9A4-7A2C-7000-8000-000000000001');
$invoiceId->identityValue(); # 0190b9a4-7a2c-7000-8000-000000000001

InvoiceId::generate()->equals(other: $invoiceId); # false
```

`from` raises `InvalidUuid` like [fromV7](#uuid).

### Entities

An entity is recognized by its identity, whatever its other fields are. Every aggregate is an entity, and an object
inside an aggregate that needs an identity implements `Entity` and uses `EntityBehavior`.

#### identityProperty

The identity is read from the property `id`. Override this method when the property has another name.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Entity\Entity;
use TinyBlocks\BuildingBlocks\Entity\EntityBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;

final readonly class Sku implements SingleIdentity
{
    use SingleIdentityBehavior;

    public function __construct(public string $value)
    {
    }
}

final class OrderLine implements Entity
{
    use EntityBehavior;

    public function __construct(private Sku $sku, private(set) int $quantity)
    {
    }

    protected function identityProperty(): string
    {
        return 'sku';
    }
}

$line = new OrderLine(sku: new Sku(value: 'sku-1'), quantity: 2);
$line->identityValue(); # sku-1
```

#### identity, identityName, and identityValue

Return the identity object, the name of the property that holds it, and its raw value.

```php
$order->identity();      # OrderId
$order->identityName();  # id
$order->identityValue(); # ord-1
```

Every method that needs the identity raises `TinyBlocks\BuildingBlocks\Exceptions\MissingIdentityProperty` when the
property does not exist.

#### sameIdentityOf and identityEquals

Compare the identity of the entity with the one of another entity, or with an identity.

```php
$other = Order::place(id: new OrderId(value: 'ord-1'), item: 'pen');
$order->sameIdentityOf(other: $other);                      # true
$order->identityEquals(other: new OrderId(value: 'ord-2')); # false
```

### Aggregates

An aggregate is the entity that guards a group of objects, and the only one that a repository loads and stores.

#### Choosing the interface

| Interface               | Use it when                                                     |
|-------------------------|-----------------------------------------------------------------|
| `AggregateRoot`         | The aggregate has state and no events.                          |
| `EventualAggregateRoot` | The state is stored, and the events are published as a result.  |
| `EventSourcingRoot`     | Only the events are stored, and the state is rebuilt from them. |

All of them are in `TinyBlocks\BuildingBlocks\Aggregate`. The last two are different answers to what is the source of
truth, so one aggregate cannot be both. Different aggregates of an application can use different ones.

#### aggregateType

Returns the short class name. It is stored in each [EventRecord](#eventrecord), so renaming the class changes it.

```php
$order->aggregateType(); # Order
```

#### aggregateVersion

Returns the number of the last recorded event. It starts at `0`, and each event adds one.

```php
$order->aggregateVersion()->value; # 1
```

Store it with the state, and use it to find two processes that changed the same aggregate. **The library does not check
it against the database.** Your repository has to refuse the write when the stored version is not `loadedVersion()`,
the version before the recorded events. Read it before [pullEvents](#pullevents):
`UPDATE orders SET aggregate_version = :current WHERE id = :id AND aggregate_version = :loaded`.

When [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) converts an aggregate to an array, it leaves out the
version and the recorded events.

#### modelVersion

Returns the version of the class, as `TinyBlocks\BuildingBlocks\Aggregate\ModelVersion`. The default is `0`. When the
properties change and the stored states keep the old shape, override it to return `ModelVersion::of(value: 1)`, so that
your migration code knows which shape it reads.

```php
$order->modelVersion()->value; # 0
```

### Domain events

A domain event is a fact that happened in the domain. It carries only the data of that fact, implements `DomainEvent`,
and uses `DomainEventBehavior`, which gives a default to all the methods but `eventType`.

#### eventType

Returns the name that is stored with the event. It does not depend on the class name, so keep it when you rename the
class. It starts with an uppercase letter and has only ASCII letters and digits, two characters at least.

```php
new OrderPlaced(item: 'book')->eventType(); # OrderPlaced
```

The library keeps the name in a `TinyBlocks\BuildingBlocks\Event\EventType`, with the text in the property `value`. To
read a stored name, create one with `EventType::fromString`. `fromDomainEvent` and `fromIntegrationEvent` take the name
from an event.

```php
EventType::fromString(value: 'OrderPlaced')->value; # OrderPlaced
```

The three raise `InvalidEventType` when the name is out of the format above.

#### revision

Returns the version of the fields of the event, as `TinyBlocks\BuildingBlocks\Event\Revision`. The default is `1`. When
the fields change, override it to return `Revision::of(value: 2)`, and convert the events already stored with an
[upcaster](#upcasting).

```php
new OrderPlaced(item: 'book')->revision()->value; # 1
```

#### occurredAt

Returns the moment when the event happened. The default is `null`, and the event then gets the moment when it is
recorded. Override it when the caller gives the moment, so that the aggregate does not read the clock.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Event\DomainEvent;
use TinyBlocks\BuildingBlocks\Event\DomainEventBehavior;
use TinyBlocks\BuildingBlocks\Utc;

final readonly class OrderShipped implements DomainEvent
{
    use DomainEventBehavior;

    public function __construct(public string $carrier, public Utc $shippedAt)
    {
    }

    public function eventType(): string
    {
        return 'OrderShipped';
    }

    public function occurredAt(): Utc
    {
        return $this->shippedAt;
    }
}

$event = new OrderShipped(carrier: 'DHL', shippedAt: Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00'));
$event->occurredAt()->toIso8601(); # 2026-02-17T10:30:00.000000+00:00
```

### Recording events

An aggregate keeps the events it records in a buffer, until the repository takes them. `pullEvents` and `peekEvents`
work the same in an event-sourced aggregate.

#### pushEvent

Records an event with the next version of the aggregate. It is protected: call it inside the methods of an
`EventualAggregateRoot`, after they change the state.

```php
$this->pushEvent(event: new OrderPlaced(item: $item));
```

Raises `InvalidEventType` when [eventType](#eventtype) returns a name out of the format, and the version stays as it was.

#### pullEvents

Returns the recorded events and empties the buffer. Store the state and the events in the same transaction, or a failure
between the two writes loses one of them.

```php
$placed = Order::place(id: $orderId, item: 'book');
$placed->pullEvents()->count(); # 1
$placed->pullEvents()->count(); # 0
```

The events are not returned twice, so load the aggregate again after a save or a rollback.

#### peekEvents

Returns the recorded events and keeps the buffer. Use it to look at them, such as in tests.

```php
$placed = Order::place(id: $orderId, item: 'book');
$placed->peekEvents()->first()->event->item; # book
$placed->pullEvents()->count();              # 1
```

#### EventRecord

`pullEvents` and `peekEvents` return an `EventRecords`, a [collection](https://github.com/tiny-blocks/collection) of
`EventRecord`. The record adds to the event what is needed to store it:

| Property           | Content                                                                            |
|--------------------|------------------------------------------------------------------------------------|
| `id`               | A new version 7 [Uuid](#uuid).                                                     |
| `event`            | The domain event.                                                                  |
| `revision`         | The `revision` of the event.                                                       |
| `eventType`        | The `eventType` of the event.                                                      |
| `occurredAt`       | The `occurredAt` of the event, or the moment when it was recorded, as [Utc](#utc). |
| `aggregateId`      | The identity of the aggregate.                                                     |
| `aggregateType`    | The type of the aggregate.                                                         |
| `aggregateVersion` | The version of the aggregate after this event.                                     |

The aggregate builds the records. In tests, and when you read stored events, build one with `from`:

```php
$event = new OrderPlaced(item: 'book');
$version = AggregateVersion::first();
EventRecord::from(event: $event, aggregateId: $orderId, aggregateType: 'Order', aggregateVersion: $version);
```

`from` also takes `id` and `occurredAt`, to give a stored event its original values. `EventRecord` is in
`TinyBlocks\BuildingBlocks\Event`.

### Reloading an aggregate

An `EventualAggregateRoot` is rebuilt from its stored state without a call to its constructor. The next event continues
from the version that is given.

#### reconstituteStrict

Rebuilds the aggregate and checks that every property has a value. Use it when the whole state is stored.

```php
$version = AggregateVersion::of(value: 7);
$loaded = Order::reconstituteStrict(identity: $orderId, aggregateState: ['item' => 'pen'], aggregateVersion: $version);
$loaded->aggregateVersion()->value; # 7
```

The keys of `aggregateState` are property names, and a key that matches no property is ignored. When a parent class has
a private property with the same name as one of the aggregate, its key is `Fully\Qualified\ParentClass::name`. The set
hooks of the properties run, in the order of the keys, so a hook must accept a value that was already stored.

Raises `IncompleteAggregateState` when a property is left without a value. A property that has a default value, or that
has no type, is never reported.

#### reconstitutePartial

Takes the same arguments and skips that check. Use it when only a part of the state is stored.

```php
$version = AggregateVersion::of(value: 7);
$loaded = Order::reconstitutePartial(identity: $orderId, aggregateState: [], aggregateVersion: $version);
$loaded->identityValue(); # ord-1
```

Override it to control how the aggregate is built. `reconstituteStrict` calls the override too. In this example,
`InvoiceId` is an identity like `OrderId`:

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRootBehavior;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\EventRecords;

final class Invoice implements EventualAggregateRoot
{
    use EventualAggregateRootBehavior;

    private function __construct(private InvoiceId $id, private(set) int $cents)
    {
    }

    public static function reconstitutePartial(
        Identity $identity,
        array $aggregateState,
        AggregateVersion $aggregateVersion
    ): static {
        if (!$identity instanceof InvoiceId) {
            throw new InvalidArgumentException(message: 'An invoice needs an InvoiceId.');
        }

        $invoice = new Invoice(id: $identity, cents: (int)$aggregateState['cents']);
        $invoice->recordedEvents = EventRecords::createFromEmpty();
        $invoice->aggregateVersion = $aggregateVersion;

        return $invoice;
    }
}
```

Keep the names and the types of the parameters, and set `recordedEvents` and `aggregateVersion` as above.

### Integration events

A translator turns a domain event, which changes with the model, into an integration event, which is the contract that
other systems read. These types are in `TinyBlocks\BuildingBlocks\Event`.

#### IntegrationEvent

The event type is the short class name, so renaming the class changes the contract. Name it as the consumers call the
fact, without a technical suffix. Override `revision` when the public fields change. The default is `1`, and it does not
depend on the revision of the domain event.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Event\IntegrationEvent;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventBehavior;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventTranslator;
use TinyBlocks\BuildingBlocks\Event\IntegrationEventTranslators;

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

$translators = IntegrationEventTranslators::createFrom(elements: [new OrderPlacedTranslator()]);
```

#### IntegrationEventTranslator

`supports` tells whether the translator handles a record, and `translate` returns the integration event. `translate` is
called only for a record that `supports` accepted. Keep both free of side effects, such as a query or a request.

#### findFor

Returns the first translator that supports the record, or `null` when the event is internal and must not be published.

```php
$record = $records->first();
$translators->findFor(record: $record)?->translate(record: $record)->product; # book
```

#### IntegrationEventRecord

Has the same properties as [EventRecord](#eventrecord). The event, its type, and its revision come from the integration
event. The others come from the original record, the `id` included, so consumers can use it to ignore a repeated event.

```php
$event = $translators->findFor(record: $record)->translate(record: $record);
$public = IntegrationEventRecord::from(eventRecord: $record, integrationEvent: $event);
$public->eventType->value; # PurchaseReceived
```

### Event sourcing

An `EventSourcingRoot` stores only its events. It changes only through them, and its constructor is never called.

#### when

Applies an event to the state and records it. It is protected, like `pushEvent`. The handler is the method named `when`
followed by the `eventType` of the event.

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
        # Validate here. The handler runs again each time the events are replayed.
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

# The repository stores these records.
$cartRecords = $cart->pullEvents();
$cart->productIds; # ['prod-1', 'prod-2']
```

An event whose handler throws is not recorded. Inside the handler, `aggregateVersion` is still the version before the
event. A handler must not record another event: `when` then raises `EventRecordedByHandler`.

Raises `EventHandlerMethodNotFound` when the handler does not exist, and `InvalidEventType` like
[pushEvent](#pushevent).

#### eventHandlers

Override it to choose the handlers yourself. Return a map from the class of each event to its handler:

```php
return [ProductAdded::class => $this->onProductAdded(...)];
```

A map that is not empty replaces the naming convention. `when` and `reconstitute` then raise `NoEventHandlerRegistered`
for an event that is not in it.

#### blank

Creates the aggregate with an identity, no events, and the version `0`.

```php
Cart::blank(identity: $cartId)->aggregateVersion()->value; # 0
```

#### reconstitute

Rebuilds the aggregate from its records, ordered by the aggregate version. Pass a [snapshot](#snapshots) to replay only
the records after it.

```php
Cart::reconstitute(records: $cartRecords, identity: $cartId)->productIds; # ['prod-1', 'prod-2']
```

| Input                                                                        | Result                            |
|------------------------------------------------------------------------------|-----------------------------------|
| A record that is repeated, out of order, or already included in the snapshot | Raises `EventStreamOutOfOrder`    |
| A snapshot of another identity                                               | Raises `SnapshotIdentityMismatch` |
| A gap between two versions                                                   | Is accepted                       |
| A record of another aggregate, or a snapshot of another aggregate type       | Is not checked                    |

It raises `EventHandlerMethodNotFound` under the same condition as [when](#when).

### Snapshots

A snapshot keeps the state of an event-sourced aggregate at one version, so that a reload does not replay all its
events. These types are in `TinyBlocks\BuildingBlocks\Snapshot`, and the examples use the `Cart` above.

#### Snapshot

`fromAggregate` takes a snapshot, and `reconstitute` starts from it.

```php
$snapshot = Snapshot::fromAggregate(aggregate: $cart);
$cart->addProduct(productId: 'prod-3');
$reloaded = Cart::reconstitute(records: $cart->pullEvents(), identity: $cartId, snapshot: $snapshot);
```

Store these fields, and pass them to `Snapshot::restore`, which has parameters with the same names. Write the state with
[tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), because `json_encode` drops the private properties of the
objects in it.

| Method               | Returns                                                                                |
|----------------------|----------------------------------------------------------------------------------------|
| `createdAt()`        | The moment when it was taken, as [Utc](#utc).                                          |
| `aggregateId()`      | The `identityValue` of the aggregate. Restore the same value, not the bytes of a UUID. |
| `aggregateType()`    | The type of the aggregate.                                                             |
| `aggregateState()`   | What [snapshotState](#snapshotstate-and-applysnapshot) returned.                       |
| `aggregateVersion()` | The version of the aggregate.                                                          |

#### snapshotState and applySnapshot

`snapshotState` returns the state to keep. By default it has every property that has a value, the identity and the
private ones included. **Override it to leave out secrets**, and services such as a logger:

```php
return ['productIds' => $this->productIds];
```

`applySnapshot` has no default. It copies the state of the snapshot to the properties, as `Cart` does above. The values
are in the snapshot as they are, objects included, so rebuild them there when your store returns another form.

#### belongsTo

Tells whether the snapshot was taken from an aggregate with that identity. The values are compared by their text, so an
integer that the store returns as text still matches.

```php
$snapshot->belongsTo(identity: new CartId(value: 'cart-2')); # false
```

#### Snapshotter

Implement it to store snapshots. `SnapshotterBehavior` gives it `take`, which takes the snapshot of an aggregate and
passes it to your `persist` method.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshotter;
use TinyBlocks\BuildingBlocks\Snapshot\SnapshotterBehavior;

final class InMemorySnapshotter implements Snapshotter
{
    use SnapshotterBehavior;

    private(set) ?Snapshot $latest = null;

    protected function persist(Snapshot $snapshot): void
    {
        $this->latest = $snapshot;
    }
}

$snapshotter = new InMemorySnapshotter();
```

```php
$snapshotter->take(aggregate: $cart);
$snapshotter->latest->aggregateState()['productIds']; # ['prod-1', 'prod-2', 'prod-3']
```

#### SnapshotCondition

Decides when to take a snapshot.

| Condition                       | `shouldSnapshot(aggregate:)` returns `true` |
|---------------------------------|---------------------------------------------|
| `SnapshotEvery::events(count:)` | Every `count` events.                       |
| `SnapshotNever::create()`       | Never.                                      |

```php
$cart->addProduct(productId: 'prod-4');
SnapshotEvery::events(count: 2)->shouldSnapshot(aggregate: $cart); # true
```

Ask it once for each save, before `pullEvents`, and keep the answer. Take the snapshot after the commit, or in the same
transaction when it is stored in the same database, or a rollback leaves a snapshot of events that were not stored.

After `pullEvents`, `SnapshotEvery` sees only the current version, and misses a multiple of `count` that several events
jumped over.

Raises `InvalidSnapshotCount` when `count` is below `1`.

Implement the interface for a rule of your own:

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Snapshot\SnapshotCondition;

final readonly class WhenProductIsAdded implements SnapshotCondition
{
    public function shouldSnapshot(EventSourcingRoot $aggregate): bool
    {
        $isAdded = static fn(EventRecord $record): bool => $record->event instanceof ProductAdded;

        return !is_null($aggregate->peekEvents()->findBy(predicates: $isAdded));
    }
}
```

### Upcasting

An upcaster converts the payload of an old event revision to the next one after it is read, and the stored data does not
change. These types are in `TinyBlocks\BuildingBlocks\Upcast`.

#### SingleUpcasterBehavior

Gives an `Upcaster` the check of the type and the revision, declared in three constants. Write only `rewrite`, which
receives the old payload and returns the new one.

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

# The type, the revision, and the payload, as they were stored.
$stored = IntermediateEvent::from(
    type: EventType::fromString(value: 'ProductAdded'),
    revision: Revision::of(value: 1),
    serializedEvent: ['productId' => 'prod-1']
);

$upcasters = Upcasters::createFrom(elements: [new ProductAddedQuantityUpcaster()]);
$current = $upcasters->chain(event: $stored);

$current->revision->value; # 2
$current->serializedEvent; # ['productId' => 'prod-1', 'quantity' => 1]
```

#### chain

Passes an event through the upcasters once, in the order they were given. Give revision 1 to 2 before 2 to 3. An event
of another type or revision passes unchanged.

#### upcast

Converts one `IntermediateEvent`, and returns another. Implement it yourself, without the trait, when the rule does not
fit in the three constants. Return the event as it came when it does not apply, or a copy with the new values:

```php
return $event->withSerializedEvent(serializedEvent: $payload)->withRevision(revision: Revision::of(value: 3));
```

#### DefaultValues

Returns an empty value for each primitive type, to fill a field that old events do not have.

```php
DefaultValues::get(); # ['int' => 0, 'bool' => false, 'array' => [], 'float' => 0.0, 'string' => '']
```

### Value types

These types are immutable, and `equals` compares them by value.

#### Uuid

`TinyBlocks\BuildingBlocks\Uuid` creates and validates identifiers. Version 7 is ordered by the moment of creation.

| Method           | Returns                                                                      |
|------------------|------------------------------------------------------------------------------|
| `generateV7()`   | A new version 7 identifier.                                                  |
| `from(value:)`   | The identifier of a text, in any version.                                    |
| `fromV7(value:)` | The same, and accepts only version 7.                                        |
| `toString()`     | The text of the identifier, in lowercase. A cast to `string` gives the same. |

```php
Uuid::from(value: '0190B9A4-7A2C-7000-8000-000000000001')->toString(); # 0190b9a4-7a2c-7000-8000-000000000001
```

`from` and `fromV7` raise `InvalidUuid` when the text is not a valid identifier. `tryFrom` and `tryFromV7` return `null`
instead.

#### Utc

`TinyBlocks\BuildingBlocks\Utc` is a moment in UTC, with microseconds. Any offset is converted.

| Method                  | Returns                                                                                |
|-------------------------|----------------------------------------------------------------------------------------|
| `now()`                 | The current moment.                                                                    |
| `fromIso8601(value:)`   | The moment of an ISO 8601 text, with or without a fraction of a second.                |
| `fromInstant(instant:)` | The moment of an `Instant` of [tiny-blocks/time](https://github.com/tiny-blocks/time). |
| `toIso8601()`           | The text, always with six fractional digits.                                           |
| `toInstant()`           | The same moment, as an `Instant`.                                                      |

```php
Utc::fromIso8601(value: '2026-02-17T07:30:00-03:00')->toIso8601(); # 2026-02-17T10:30:00.000000+00:00
```

`fromIso8601` raises `InvalidUtc` when the text is not valid.

#### AggregateVersion, ModelVersion, and Revision

Integers with an order, read from the property `value`.

| Type               | Lowest value | Created with                                     | Raises below the lowest value |
|--------------------|--------------|--------------------------------------------------|-------------------------------|
| `AggregateVersion` | `0`          | `of`, `initial` (`0`), `first` (`1`), and `next` | `InvalidAggregateVersion`     |
| `ModelVersion`     | `0`          | `of` and `initial` (`0`)                         | `InvalidModelVersion`         |
| `Revision`         | `1`          | `of` and `initial` (`1`)                         | `InvalidRevision`             |

```php
$version = AggregateVersion::of(value: 5);
$version->isAfter(other: AggregateVersion::first()); # true
$version->next()->value;                             # 6
```

`isAfter` and `isBefore` come from `OrdinalBehavior`, and compare two values of the same type. A type of your own gets
them by implementing `TinyBlocks\BuildingBlocks\Ordinal` and using that trait.

### JSON

`json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), installed with this library, write the
same structure.

#### Written forms

| Type                                           | JSON                                                   |
|------------------------------------------------|--------------------------------------------------------|
| `Uuid`, `EventType`                            | Text.                                                  |
| `Utc`                                          | ISO 8601 text, with microseconds.                      |
| `Revision`, `ModelVersion`, `AggregateVersion` | Integer.                                               |
| `EventRecords`                                 | A list with one object per record, the event included. |

After `filter` or `slice`, `EventRecords` keeps the keys, so it is written as an object. `discardingKeys` makes it a
list again.

An event is written with **every property, the private ones included**. Mark with `TinyBlocks\Mapper\Transient` what
must stay out, such as a secret. An event with a single property is written as the value of that property, unless that
value is an object with several fields, which keeps the name.

**`json_encode` of a single `EventRecord` or `IntegrationEventRecord` does not follow this.** It writes every public
property of the event, the ones marked with `Transient` included. Encode an `EventRecords`, or use the mapper.

#### JsonIdentityBehavior

Writes an identity of yours in JSON: its value, or an object when it is compound. Without it, `json_encode` writes an
object with only the public properties.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Entity\JsonIdentityBehavior;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;

final readonly class CustomerId implements SingleIdentity, JsonSerializable
{
    use SingleIdentityBehavior;
    use JsonIdentityBehavior;

    public function __construct(private string $value)
    {
    }
}

json_encode(['customerId' => new CustomerId(value: 'cus-1')]); # {"customerId":"cus-1"}
```

## FAQ

### 01. What is the difference between AggregateVersion and ModelVersion?

`AggregateVersion` counts the events of one instance and serves to detect concurrent writes. `ModelVersion` is the
version of the class, the same for all instances, and tells which shape a stored state has.

### 02. Should a domain event carry the aggregate identity, its type, or its version?

No. The [EventRecord](#eventrecord) already carries them. Add an identity to the event only when it is part of the fact,
such as the identity of another aggregate. A method that writes the event as an array or JSON does not belong in it
either. That is the work of the code that stores it.

### 03. Can I send a domain event to other systems without a translator?

You should not. Every change in the internal event would change what the consumers receive, and nothing would warn you.
Write the translator even when both events have the same fields.

### 04. Do the events work with a PSR-14 dispatcher?

Yes. PSR-14 accepts any object as an event, so pass `$record->event` to the dispatcher.

## License

**Building Blocks** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
