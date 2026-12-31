# Building Blocks

[![License](https://img.shields.io/badge/license-MIT-green)](https://github.com/tiny-blocks/building-blocks/blob/main/LICENSE)

* [Overview](#overview)
* [Installation](#installation)
* [How to use](#how-to-use)
    + [AggregateRoot](#aggregateroot)
    + [AggregateRootBehavior](#aggregaterootbehavior)
    + [EventualAggregateRoot](#eventualaggregateroot)
    + [EventualAggregateRootBehavior](#eventualaggregaterootbehavior)
    + [EventSourcingRoot](#eventsourcingroot)
    + [EventSourcingRootBehavior](#eventsourcingrootbehavior)
    + [AggregateVersion](#aggregateversion)
    + [ModelVersion](#modelversion)
    + [Entity](#entity)
    + [EntityBehavior](#entitybehavior)
    + [Identity](#identity)
    + [SingleIdentity](#singleidentity)
    + [SingleIdentityBehavior](#singleidentitybehavior)
    + [CompoundIdentity](#compoundidentity)
    + [CompoundIdentityBehavior](#compoundidentitybehavior)
    + [UuidV7IdentityBehavior](#uuidv7identitybehavior)
    + [JsonIdentityBehavior](#jsonidentitybehavior)
    + [DomainEvent](#domainevent)
    + [DomainEventBehavior](#domaineventbehavior)
    + [EventType](#eventtype)
    + [Revision](#revision)
    + [EventRecord](#eventrecord)
    + [EventRecords](#eventrecords)
    + [IntegrationEvent](#integrationevent)
    + [IntegrationEventBehavior](#integrationeventbehavior)
    + [IntegrationEventTranslator](#integrationeventtranslator)
    + [IntegrationEventTranslators](#integrationeventtranslators)
    + [IntegrationEventRecord](#integrationeventrecord)
    + [Snapshot](#snapshot)
    + [Snapshotter](#snapshotter)
    + [SnapshotterBehavior](#snapshotterbehavior)
    + [SnapshotCondition](#snapshotcondition)
    + [SnapshotEvery](#snapshotevery)
    + [SnapshotNever](#snapshotnever)
    + [Upcaster](#upcaster)
    + [SingleUpcasterBehavior](#singleupcasterbehavior)
    + [Upcasters](#upcasters)
    + [IntermediateEvent](#intermediateevent)
    + [DefaultValues](#defaultvalues)
    + [Utc](#utc)
    + [Ordinal](#ordinal)
    + [OrdinalBehavior](#ordinalbehavior)
* [FAQ](#faq)
* [License](#license)
* [Contributing](#contributing)

## Overview

[Building Blocks](https://tiny-blocks.github.io/building-blocks/) provides the tactical patterns of Domain-Driven Design
as PHP interfaces and traits: identities, entities, aggregates, domain events, integration events, event sourcing,
snapshots, and upcasters.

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

The short examples below use the same classes and variables. The types are in these namespaces:

| Namespace                             | Types                                                                |
|---------------------------------------|----------------------------------------------------------------------|
| `TinyBlocks\BuildingBlocks`           | `Utc`, `Ordinal`, and `OrdinalBehavior`.                             |
| `TinyBlocks\BuildingBlocks\Entity`    | The entities and the identities.                                     |
| `TinyBlocks\BuildingBlocks\Event`     | The events, their records, their types, `Revision`, and translators. |
| `TinyBlocks\BuildingBlocks\Upcast`    | The upcasters, `IntermediateEvent`, and `DefaultValues`.             |
| `TinyBlocks\BuildingBlocks\Snapshot`  | The snapshots, their conditions, and the snapshotter.                |
| `TinyBlocks\BuildingBlocks\Aggregate` | The aggregates, `AggregateVersion`, and `ModelVersion`.              |

The identities, the versions, the records, and the other small types are immutable value objects, so `equals` compares
them by value.

The exceptions are in `TinyBlocks\BuildingBlocks\Exceptions`.

### AggregateRoot

An aggregate is the entity that guards a group of objects, and the only one that a repository loads and stores. It is an
[Entity](#entity), and has the methods of that interface too. Choose one of the three interfaces:

| Interface               | Use it when                                                     |
|-------------------------|-----------------------------------------------------------------|
| `AggregateRoot`         | The aggregate has state and no events.                          |
| `EventualAggregateRoot` | The state is stored, and the events are published as a result.  |
| `EventSourcingRoot`     | Only the events are stored, and the state is rebuilt from them. |

The last two extend `AggregateRoot`. They are different answers to what is the source of truth, so one aggregate cannot
be both. Different aggregates of an application can use different ones.

When [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper) converts an aggregate to an array, it leaves out the
version and the recorded events.

#### AggregateRoot::aggregateType

Returns the short class name. It is stored in each [EventRecord](#eventrecord), so renaming the class changes it.

```php
$order->aggregateType(); # Order
```

#### AggregateRoot::aggregateVersion

Returns the number of the last recorded event, as an [AggregateVersion](#aggregateversion). It starts at `0`, and each
event adds one. Store it with the state, and use it to find two processes that changed the same aggregate, as
[AggregateRootBehavior::loadedVersion](#aggregaterootbehaviorloadedversion) explains.

```php
$order->aggregateVersion()->value; # 1
```

#### AggregateRoot::modelVersion

Returns the version of the class, as a [ModelVersion](#modelversion). The default is `0`. When the properties change and
the stored states keep the old shape, override it to return `ModelVersion::of(value: 1)`, so that your migration code
knows which shape it reads.

```php
$order->modelVersion()->value; # 0
```

### AggregateRootBehavior

The trait that implements [AggregateRoot](#aggregateroot).
[EventualAggregateRootBehavior](#eventualaggregaterootbehavior) and
[EventSourcingRootBehavior](#eventsourcingrootbehavior) include it, so every aggregate has the method below.

#### AggregateRootBehavior::loadedVersion

Returns the version that the aggregate had before the events that are still in the buffer.

```php
$placed = Order::place(id: $orderId, item: 'book');
$placed->loadedVersion()->value;    # 0
$placed->aggregateVersion()->value; # 1
```

**The library does not check the version against the database.** Your repository has to refuse the write when the stored
version is not `loadedVersion()`. Read it before `pullEvents`, because it is the same as `aggregateVersion()` once the
buffer is empty:

```sql
UPDATE orders SET aggregate_version = :current WHERE id = :id AND aggregate_version = :loaded
```

### EventualAggregateRoot

An aggregate whose state is stored, and that publishes its events as a result. It keeps the events it records in a
buffer, until the repository takes them. It is an [AggregateRoot](#aggregateroot), and has the methods of that interface
too.

It is rebuilt from its stored state without a call to its constructor. The next event continues from the version that is
given.

#### EventualAggregateRoot::reconstituteStrict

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
has no type, is never reported. The exception lists the others in its `propertyNames` property.

#### EventualAggregateRoot::reconstitutePartial

Rebuilds the aggregate as [EventualAggregateRoot::reconstituteStrict](#eventualaggregaterootreconstitutestrict) does,
and skips the check. Use it when only a part of the state is stored.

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

#### EventualAggregateRoot::pullEvents

Returns the recorded events, as [EventRecords](#eventrecords), and empties the buffer. Store the state and the events in
the same transaction, or a failure between the two writes loses one of them.

```php
$placed = Order::place(id: $orderId, item: 'book');
$placed->pullEvents()->count(); # 1
$placed->pullEvents()->count(); # 0
```

The events are not returned twice, so load the aggregate again after a save or a rollback.

#### EventualAggregateRoot::peekEvents

Returns the recorded events, as [EventRecords](#eventrecords), and keeps the buffer. Use it to look at them, such as in
tests.

```php
$placed = Order::place(id: $orderId, item: 'book');
$placed->peekEvents()->first()->event->item; # book
$placed->pullEvents()->count();              # 1
```

### EventualAggregateRootBehavior

The trait that implements [EventualAggregateRoot](#eventualaggregateroot).

#### EventualAggregateRootBehavior::pushEvent

Records an event with the next version of the aggregate. It is protected. Call it inside the methods of the aggregate,
after they change the state.

```php
# Order::place calls $this->pushEvent(event: new OrderPlaced(item: $item)).
$placed = Order::place(id: new OrderId(value: 'ord-2'), item: 'pen');
$placed->aggregateVersion()->value;               # 1
$placed->peekEvents()->first()->eventType->value; # OrderPlaced
```

Raises `InvalidEventType` when [DomainEvent::eventType](#domaineventeventtype) returns a name out of the format, and the
version stays as it was.

### EventSourcingRoot

An aggregate that stores only its events. It changes only through them, and its constructor is never called. It is an
[AggregateRoot](#aggregateroot), and has the methods of that interface too.

A public method of the aggregate checks its rules and calls
[EventSourcingRootBehavior::when](#eventsourcingrootbehaviorwhen), and a handler changes the state:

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

The next examples use this `Cart` and its variables.

#### EventSourcingRoot::blank

Creates the aggregate with an identity, no events, and the version `0`.

```php
Cart::blank(identity: $cartId)->aggregateVersion()->value; # 0
```

#### EventSourcingRoot::reconstitute

Rebuilds the aggregate from its records, ordered by the aggregate version. Pass a [Snapshot](#snapshot) to replay only
the records after it.

```php
Cart::reconstitute(records: $cartRecords, identity: $cartId)->productIds; # ['prod-1', 'prod-2']
```

| Input                                                                        | Result                               |
|------------------------------------------------------------------------------|--------------------------------------|
| A record of another identity                                                 | Raises `EventStreamIdentityMismatch` |
| A record that is repeated, out of order, or already included in the snapshot | Raises `EventStreamOutOfOrder`       |
| A snapshot of another identity                                               | Raises `SnapshotIdentityMismatch`    |
| A gap between two versions                                                   | Is accepted                          |
| A record with a compound identity, given a single one, or the opposite       | Is accepted                          |
| A record or a snapshot of another aggregate type                             | Is not checked                       |

Identities are compared as [Snapshot::belongsTo](#snapshotbelongsto) does.

Raises `EventHandlerMethodNotFound` or `NoEventHandlerRegistered` when an event has no handler, by the rules of
[EventSourcingRootBehavior::when](#eventsourcingrootbehaviorwhen) and
[EventSourcingRoot::eventHandlers](#eventsourcingrooteventhandlers).

#### EventSourcingRoot::eventHandlers

Returns the handlers that you choose yourself. The default is an empty array, and the handlers are then found by their
names. To choose them, return a map from the class of each event to its handler, such as
`[ProductAdded::class => $this->onProductAdded(...)]`.

```php
$cart->eventHandlers(); # []
```

A map that is not empty replaces the naming convention. `when` and `reconstitute` then raise `NoEventHandlerRegistered`
for an event that is not in it.

#### EventSourcingRoot::pullEvents

Returns the recorded events and empties the buffer, by the rules of
[EventualAggregateRoot::pullEvents](#eventualaggregaterootpullevents).

```php
$cart->addProduct(productId: 'prod-3');
$cart->pullEvents()->count(); # 1
$cart->pullEvents()->count(); # 0
```

#### EventSourcingRoot::peekEvents

Returns the recorded events and keeps the buffer, as
[EventualAggregateRoot::peekEvents](#eventualaggregaterootpeekevents) does.

```php
$cart->addProduct(productId: 'prod-3');
$cart->peekEvents()->last()->aggregateVersion->value; # 3
$cart->peekEvents()->isEmpty();                       # false
```

#### EventSourcingRoot::snapshotState

Returns the state to keep in a [Snapshot](#snapshot). By default, it has every property that has a value, the identity
and the private ones included. **Override it to leave out secrets**, and services such as a logger. It then returns only
what the snapshot needs, such as `['productIds' => $this->productIds]`.

```php
array_keys($cart->snapshotState()); # ['id', 'productIds']
```

#### EventSourcingRoot::applySnapshot

Copies the state of a snapshot to the properties, as `Cart` does above. It has no default. The values are in the
snapshot as they are, objects included, so rebuild them there when your store returns another form.

```php
$empty = Cart::blank(identity: $cartId);
$empty->applySnapshot(snapshot: Snapshot::fromAggregate(aggregate: $cart));
$empty->productIds; # ['prod-1', 'prod-2']
```

### EventSourcingRootBehavior

The trait that implements [EventSourcingRoot](#eventsourcingroot), except `applySnapshot`.

#### EventSourcingRootBehavior::when

Applies an event to the state and records it. It is protected. Call it inside the methods of the aggregate. The handler
is the method named `when` followed by the `eventType` of the event, unless
[EventSourcingRoot::eventHandlers](#eventsourcingrooteventhandlers) gives another one.

```php
# Cart::addProduct calls $this->when(event: new ProductAdded(productId: $productId)).
$cart->addProduct(productId: 'prod-3');
$cart->productIds;            # ['prod-1', 'prod-2', 'prod-3']
$cart->peekEvents()->count(); # 1
```

An event whose handler throws is not recorded. Inside the handler, `aggregateVersion` is still the version before the
event.

Raises `EventHandlerMethodNotFound` when the handler does not exist, and `InvalidEventType` when
[DomainEvent::eventType](#domaineventeventtype) returns a name out of the format. A handler must not record another
event. `when` then raises `EventRecordedByHandler`, and the aggregate must be discarded, since its state may have
changed.

### AggregateVersion

The number of the last event of an aggregate, from `0`. Read it from the property `value`. It is an [Ordinal](#ordinal),
and has the methods of [OrdinalBehavior](#ordinalbehavior) too.

#### AggregateVersion::of

Creates a version from a number.

```php
AggregateVersion::of(value: 5)->value; # 5
```

Raises `InvalidAggregateVersion` when the number is below `0`.

#### AggregateVersion::initial

Creates the version `0`, of an aggregate without events.

```php
AggregateVersion::initial()->value; # 0
```

#### AggregateVersion::first

Creates the version `1`, of the first event.

```php
AggregateVersion::first()->value; # 1
```

#### AggregateVersion::next

Returns the version after this one.

```php
AggregateVersion::of(value: 5)->next()->value; # 6
```

#### AggregateVersion::toJson

Returns the number as JSON.

```php
AggregateVersion::of(value: 5)->toJson(); # 5
```

### ModelVersion

The version of the class of an aggregate, from `0`. Read it from the property `value`. It is an [Ordinal](#ordinal), and
has the methods of [OrdinalBehavior](#ordinalbehavior) too.

#### ModelVersion::of

Creates a version from a number.

```php
ModelVersion::of(value: 1)->value; # 1
```

Raises `InvalidModelVersion` when the number is below `0`.

#### ModelVersion::initial

Creates the version `0`, the default of [AggregateRoot::modelVersion](#aggregaterootmodelversion).

```php
ModelVersion::initial()->value; # 0
```

#### ModelVersion::toJson

Returns the number as JSON.

```php
ModelVersion::of(value: 1)->toJson(); # 1
```

### Entity

An object that is recognized by its identity, whatever its other fields are. Every aggregate is an entity. An object
inside an aggregate that needs an identity implements `Entity` and uses [EntityBehavior](#entitybehavior).

Every method that needs the identity raises `MissingIdentityProperty` when the property that holds it does not exist.

#### Entity::identity

Returns the identity object.

```php
$order->identity()->equals(other: $orderId); # true
```

#### Entity::identityName

Returns the name of the property that holds the identity.

```php
$order->identityName(); # id
```

#### Entity::identityValue

Returns the raw value of the identity, which [Identity::identityValue](#identityidentityvalue) describes.

```php
$order->identityValue(); # ord-1
```

#### Entity::sameIdentityOf

Tells whether another entity has the same identity.

```php
$other = Order::place(id: new OrderId(value: 'ord-1'), item: 'pen');
$order->sameIdentityOf(other: $other); # true
```

#### Entity::identityEquals

Tells whether the identity of the entity is equal to the one that is given.

```php
$order->identityEquals(other: new OrderId(value: 'ord-2')); # false
```

### EntityBehavior

The trait that implements [Entity](#entity). It reads the identity from the property `id`. Override the protected method
`identityProperty` when the property has another name.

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

### Identity

The interface of every identity. An identity is a [value object](https://github.com/tiny-blocks/value-object) that
identifies an entity, so `equals` compares it by value. Implement [SingleIdentity](#singleidentity) or
[CompoundIdentity](#compoundidentity), which extend it.

#### Identity::identityValue

Returns the raw value of the identity: the field of a single identity, or an array with the fields of a compound one.

```php
$orderId->identityValue(); # ord-1
```

### SingleIdentity

An [Identity](#identity) with one field, such as a text, an integer, or a type of
[tiny-blocks/uuid](https://github.com/tiny-blocks/uuid), installed with this library.

```php
$orderId->equals(other: new OrderId(value: 'ord-1')); # true
```

When the field is an object, it must be a value object too. Any other object is compared by instance, and two identities
with the same value would be different.

### SingleIdentityBehavior

The trait that implements [SingleIdentity](#singleidentity), as `OrderId` does in the first example.

### CompoundIdentity

An [Identity](#identity) with several fields. `identityValue` returns all of them, keyed by property name.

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

### CompoundIdentityBehavior

The trait that implements [CompoundIdentity](#compoundidentity), as `AppointmentId` does above.

### UuidV7IdentityBehavior

The trait that implements a [SingleIdentity](#singleidentity) over a `UuidV7` of
[tiny-blocks/uuid](https://github.com/tiny-blocks/uuid). `identityValue` returns the text. Add
[JsonIdentityBehavior](#jsonidentitybehavior) to write it in JSON.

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
```

#### UuidV7IdentityBehavior::from

Creates the identity from the text of a version 7 identifier, in any letter case.

```php
$paidInvoiceId = InvoiceId::from(value: '0190b9a4-7a2c-7000-8000-000000000001');
$paidInvoiceId->equals(other: InvoiceId::from(value: '0190B9A4-7A2C-7000-8000-000000000001')); # true
```

Raises `TinyBlocks\Uuid\Exceptions\InvalidUuid` when the text is not a version 7 identifier.

#### UuidV7IdentityBehavior::generate

Creates the identity with a new version 7 identifier.

```php
InvoiceId::generate()->equals(other: InvoiceId::generate()); # false
```

Raises `Random\RandomException` when the system has no source of random bytes.

### JsonIdentityBehavior

The trait that writes an identity of yours in JSON: its value, or an object when it is compound. Without it,
`json_encode` writes an object with only the public properties.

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

$customerId = new CustomerId(value: 'cus-1');

$customerId->toJson();                      # "cus-1"
json_encode(['customerId' => $customerId]); # {"customerId":"cus-1"}
```

A single field whose type is an interface, such as `Uuid`, is still written as an object with the name of the property.

#### JsonIdentityBehavior::toJson

Returns the identity as JSON, the same that `json_encode` writes.

```php
new CustomerId(value: 'São Paulo/42')->toJson(); # "S\u00e3o Paulo\/42"
```

`TinyBlocks\Mapper\MappableBehavior` also has `toJson`. An identity that uses both traits says which one it keeps, with
`insteadof`.

Raises `JsonException` when a value cannot be written in JSON, such as a text that is not valid UTF-8.

### DomainEvent

A fact that happened in the domain. It carries only the data of that fact. Implement this interface and use
[DomainEventBehavior](#domaineventbehavior).

#### DomainEvent::eventType

Returns the name that is stored with the event. It does not depend on the class name, so keep it when you rename the
class. It starts with an uppercase letter and has only ASCII letters and digits, two characters at least.

```php
new OrderPlaced(item: 'book')->eventType(); # OrderPlaced
```

#### DomainEvent::revision

Returns the version of the fields of the event, as a [Revision](#revision). The default is `1`. When the fields change,
override it to return `Revision::of(value: 2)`, and convert the events already stored with an [upcaster](#upcaster).

```php
new OrderPlaced(item: 'book')->revision()->value; # 1
```

#### DomainEvent::occurredAt

Returns the moment when the event happened, as a [Utc](#utc). The default is `null`, and the event then gets the moment
when it is recorded. Override it when the caller gives the moment, so that the aggregate does not read the clock.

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

### DomainEventBehavior

The trait that gives a default to all the methods of [DomainEvent](#domainevent) but `eventType`.

### EventType

The stored name of an event, in the format of [DomainEvent::eventType](#domaineventeventtype). Read it from the property
`value`.

Every method that creates one raises `InvalidEventType` when the name is out of that format.

#### EventType::fromString

Creates a type from a stored name.

```php
EventType::fromString(value: 'OrderPlaced')->value; # OrderPlaced
```

#### EventType::fromDomainEvent

Creates a type from the `eventType` of a domain event.

```php
EventType::fromDomainEvent(event: new OrderPlaced(item: 'book'))->value; # OrderPlaced
```

#### EventType::fromIntegrationEvent

Creates a type from the short class name of an [IntegrationEvent](#integrationevent).

```php
EventType::fromIntegrationEvent(event: new PurchaseReceived(product: 'book'))->value; # PurchaseReceived
```

#### EventType::toJson

Returns the name as JSON.

```php
EventType::fromString(value: 'OrderPlaced')->toJson(); # "OrderPlaced"
```

### Revision

The version of the fields of an event, from `1`. Read it from the property `value`. It is an [Ordinal](#ordinal), and
has the methods of [OrdinalBehavior](#ordinalbehavior) too.

#### Revision::of

Creates a revision from a number.

```php
Revision::of(value: 2)->value; # 2
```

Raises `InvalidRevision` when the number is below `1`.

#### Revision::initial

Creates the revision `1`, the default of an event.

```php
Revision::initial()->value; # 1
```

#### Revision::toJson

Returns the number as JSON.

```php
Revision::of(value: 2)->toJson(); # 2
```

### EventRecord

A recorded event, with what is needed to store it.

| Property           | Content                                                                        |
|--------------------|--------------------------------------------------------------------------------|
| `id`               | A `Uuid`, a new `UuidV7` unless you give one.                                  |
| `event`            | The domain event.                                                              |
| `revision`         | The `revision` of the event.                                                   |
| `eventType`        | The `eventType` of the event.                                                  |
| `occurredAt`       | The `occurredAt` of the event, or the moment when it was recorded, as a `Utc`. |
| `aggregateId`      | The identity of the aggregate.                                                 |
| `aggregateType`    | The type of the aggregate.                                                     |
| `aggregateVersion` | The version of the aggregate after this event.                                 |

To write it in JSON, see [EventRecords::toJson](#eventrecordstojson).

#### EventRecord::from

Creates a record. The aggregate builds its own, so use it in tests, and when you read stored events.

```php
$event = new OrderPlaced(item: 'book');
$version = AggregateVersion::first();
EventRecord::from(event: $event, aggregateId: $orderId, aggregateType: 'Order', aggregateVersion: $version);
```

It also takes `id` and `occurredAt`, to give a stored event its original values.

Raises `InvalidEventType` when the `eventType` of the event is out of the format. Raises `Random\RandomException` when
no `id` is given and the system has no source of random bytes.

### EventRecords

A [collection](https://github.com/tiny-blocks/collection) of [EventRecord](#eventrecord), in the order they were
recorded. It has the methods of `Collection` too.

#### EventRecords::toJson

Returns a list with one object per record, the event included.

```php
$records->map(static fn(EventRecord $record): string => $record->event->item)->toJson(); # ["book"]
```

After `filter` or `slice`, the collection keeps the keys, so it is written as an object. `discardingKeys`, or `toJson`
with `KeyPreservation::DISCARD`, makes it a list again.

An event is written with **every property, the private ones included**. Mark with `TinyBlocks\Mapper\Transient` what
must stay out, such as a secret. An event with a single property is written as the value of that property, unless that
value is an object with several fields, which keeps the name.

**`json_encode` of a single `EventRecord` or `IntegrationEventRecord` does not follow this.** It writes every public
property of the event, the ones marked with `Transient` included. Encode an `EventRecords`, or use the mapper.

Raises `JsonException` when a value cannot be written in JSON, such as a text that is not valid UTF-8.

### IntegrationEvent

The contract that other systems read. An [IntegrationEventTranslator](#integrationeventtranslator) makes it from a
domain event, which changes with the model. Implement this interface and use
[IntegrationEventBehavior](#integrationeventbehavior).

The event type is the short class name, so renaming the class changes the contract. Name it as the consumers call the
fact, without a technical suffix.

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

#### IntegrationEvent::revision

Returns the version of the public fields, as a [Revision](#revision). The default is `1`, and it does not depend on the
revision of the domain event. Override it when the public fields change.

```php
new PurchaseReceived(product: 'book')->revision()->value; # 1
```

### IntegrationEventBehavior

The trait that gives [IntegrationEvent::revision](#integrationeventrevision) its default.

### IntegrationEventTranslator

The interface that turns a domain event into an [IntegrationEvent](#integrationevent). Implement it for each event that
leaves the application, as `OrderPlacedTranslator` above. Keep both methods free of side effects, such as a query or a
request.

#### IntegrationEventTranslator::supports

Returns whether the translator handles a record.

```php
$translator = new OrderPlacedTranslator();
$translator->supports(record: $records->first());     # true
$translator->supports(record: $cartRecords->first()); # false
```

#### IntegrationEventTranslator::translate

Returns the integration event of a record. It is called only for a record that `supports` accepted.

```php
$published = new OrderPlacedTranslator()->translate(record: $records->first());
$published->product; # book
```

### IntegrationEventTranslators

A [collection](https://github.com/tiny-blocks/collection) of translators. It has the methods of `Collection` too.

#### IntegrationEventTranslators::findFor

Returns the first translator that supports the record, or `null` when the event is internal and must not be published.

```php
$record = $records->first();
$translators->findFor(record: $record)?->translate(record: $record)->product; # book
```

### IntegrationEventRecord

A record with the same properties as [EventRecord](#eventrecord). The event, its type, and its revision come from the
integration event. The others come from the original record, the `id` included, so consumers can use it to ignore a
repeated event.

#### IntegrationEventRecord::from

Creates a record from the original one and the integration event.

```php
$event = $translators->findFor(record: $record)->translate(record: $record);
$public = IntegrationEventRecord::from(eventRecord: $record, integrationEvent: $event);
$public->eventType->value; # PurchaseReceived
```

Raises `InvalidEventType` when the class name of the event is out of the format of
[DomainEvent::eventType](#domaineventeventtype).

### Snapshot

The state of an event-sourced aggregate at one version, so that a reload does not replay all its events. The examples
use the `Cart` of [EventSourcingRoot](#eventsourcingroot).

#### Snapshot::fromAggregate

Takes a snapshot of an aggregate. [EventSourcingRoot::reconstitute](#eventsourcingrootreconstitute) starts from it, and
needs only the records after it.

```php
$snapshot = Snapshot::fromAggregate(aggregate: $cart);
$reloaded = Cart::reconstitute(records: [], identity: $cartId, snapshot: $snapshot);
$reloaded->productIds; # ['prod-1', 'prod-2']
```

#### Snapshot::restore

Creates a snapshot from its stored fields. The parameters have the names of the five methods below that return them, so
store what those methods give.

Write the state with [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), because `json_encode` drops the
private properties of the objects in it.

```php
<?php

declare(strict_types=1);

use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;
use TinyBlocks\BuildingBlocks\Utc;

$restored = Snapshot::restore(
    aggregateType: 'Cart',
    createdAt: Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00'),
    aggregateId: 'cart-1',
    aggregateState: ['productIds' => ['prod-1', 'prod-2']],
    aggregateVersion: AggregateVersion::of(value: 2)
);
$restored->aggregateId(); # cart-1
```

#### Snapshot::belongsTo

Tells whether the snapshot was taken from an aggregate with that identity.

```php
$snapshot->belongsTo(identity: new CartId(value: 'cart-2')); # false
```

The values are compared by their text, so an integer that the store returns as text still matches. A UUID matches in any
of its text forms, and as its 16 bytes. A compound identity is compared field by field, and a field that is missing or
`null` on one side is not compared.

#### Snapshot::createdAt

Returns the moment when the snapshot was taken, as a [Utc](#utc).

```php
$restored->createdAt()->toIso8601(); # 2026-02-17T10:30:00.000000+00:00
```

#### Snapshot::aggregateId

Returns the `identityValue` of the aggregate. Restore the same value. When the store gives back the bytes of a UUID,
[Snapshot::belongsTo](#snapshotbelongsto) still matches, but this method returns those bytes.

```php
$snapshot->aggregateId(); # cart-1
```

#### Snapshot::aggregateType

Returns the type of the aggregate.

```php
$snapshot->aggregateType(); # Cart
```

#### Snapshot::aggregateState

Returns the state that [EventSourcingRoot::snapshotState](#eventsourcingrootsnapshotstate) gave.

```php
$snapshot->aggregateState()['productIds']; # ['prod-1', 'prod-2']
```

#### Snapshot::aggregateVersion

Returns the version of the aggregate, as an [AggregateVersion](#aggregateversion).

```php
$snapshot->aggregateVersion()->isAfter(other: AggregateVersion::first()); # true
```

### Snapshotter

The interface of a class that stores snapshots. Implement it with [SnapshotterBehavior](#snapshotterbehavior).

#### Snapshotter::take

Takes the snapshot of an aggregate and stores it.

```php
$snapshotter->take(aggregate: $cart);
$snapshotter->latest->aggregateState()['productIds']; # ['prod-1', 'prod-2']
```

Here `$snapshotter` is the one of the next example.

### SnapshotterBehavior

The trait that gives [Snapshotter::take](#snapshottertake). It passes the snapshot to your protected method `persist`,
which stores it.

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

### SnapshotCondition

The interface that decides when to take a snapshot. The library has [SnapshotEvery](#snapshotevery) and
[SnapshotNever](#snapshotnever). Implement it for a rule of your own:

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

#### SnapshotCondition::shouldSnapshot

Returns whether a snapshot of the aggregate must be taken now.

```php
$cart->addProduct(productId: 'prod-3');
new WhenProductIsAdded()->shouldSnapshot(aggregate: $cart); # true
```

Ask it once for each save, before `pullEvents`, and keep the answer. Take the snapshot after the commit, or in the same
transaction when it is stored in the same database, or a rollback leaves a snapshot of events that were not stored.

### SnapshotEvery

A [SnapshotCondition](#snapshotcondition) that takes a snapshot every number of events.

#### SnapshotEvery::events

Creates the condition with the number of events between two snapshots.

```php
SnapshotEvery::events(count: 2)->shouldSnapshot(aggregate: $cart); # true
SnapshotEvery::events(count: 3)->shouldSnapshot(aggregate: $cart); # false
```

After `pullEvents`, it sees only the current version, and misses a multiple of `count` that several events jumped over.

Raises `InvalidSnapshotCount` when `count` is below `1`.

### SnapshotNever

A [SnapshotCondition](#snapshotcondition) that never takes a snapshot.

#### SnapshotNever::create

Creates the condition.

```php
SnapshotNever::create()->shouldSnapshot(aggregate: $cart); # false
```

### Upcaster

The interface that converts the payload of an old event revision to the next one after it is read. The stored data does
not change. Implement it with [SingleUpcasterBehavior](#singleupcasterbehavior), or yourself, when the rule does not fit
in the three constants of the trait.

#### Upcaster::upcast

Returns the event with the new values, made with
[IntermediateEvent::withSerializedEvent](#intermediateeventwithserializedevent) and
[IntermediateEvent::withRevision](#intermediateeventwithrevision), or the event as it came when the upcaster does not
apply.

```php
$upcaster = new ProductAddedQuantityUpcaster();
$upcaster->upcast(event: $stored)->serializedEvent; # ['productId' => 'prod-1', 'quantity' => 1]
$upcaster->upcast(event: $current) === $current;    # true
```

### SingleUpcasterBehavior

The trait that gives an [Upcaster](#upcaster) the check of the type and the revision, declared in three constants. Write
only the protected method `rewrite`, which receives the old payload and returns the new one.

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

The next examples use these variables.

### Upcasters

A [collection](https://github.com/tiny-blocks/collection) of upcasters. It has the methods of `Collection` too.

#### Upcasters::chain

Passes an event through the upcasters once, in the order they were given. Give revision 1 to 2 before 2 to 3. An event
of another type or revision passes unchanged.

```php
$upcasters->chain(event: $stored)->revision->value;  # 2
$upcasters->chain(event: $current)->revision->value; # 2
```

### IntermediateEvent

A stored event on its way through the upcasters. It has the properties `type`, `revision`, and `serializedEvent`, which
is the payload as an array. It is also a `Mappable` of [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper).

#### IntermediateEvent::from

Creates an event from its type, revision, and payload.

```php
$placed = EventType::fromString(value: 'OrderPlaced');
$event = IntermediateEvent::from(type: $placed, revision: Revision::initial(), serializedEvent: ['item' => 'book']);
$event->serializedEvent; # ['item' => 'book']
```

#### IntermediateEvent::withRevision

Returns a copy with another revision.

```php
$stored->withRevision(revision: Revision::of(value: 3))->revision->value; # 3
```

#### IntermediateEvent::withSerializedEvent

Returns a copy with another payload.

```php
$stored->withSerializedEvent(serializedEvent: ['productId' => 'prod-2'])->serializedEvent; # ['productId' => 'prod-2']
```

#### IntermediateEvent::matches

Tells whether the event has both the type and the revision that are given.

```php
$stored->matches(type: 'ProductAdded', revision: 1); # true
```

### DefaultValues

The empty values of the primitive types, to fill a field that old events do not have.

#### DefaultValues::get

Returns the empty value of each type, keyed by its name.

```php
$payload = DefaultValues::get();
json_encode($payload, JSON_PRESERVE_ZERO_FRACTION); # {"int":0,"bool":false,"array":[],"float":0.0,"string":""}
```

### Utc

A moment in UTC, with microseconds.

#### Utc::now

Creates the current moment.

```php
str_ends_with(Utc::now()->toIso8601(), '+00:00'); # true
```

#### Utc::fromIso8601

Creates the moment of an ISO 8601 text, with or without a fraction of a second. Any offset is converted.

```php
Utc::fromIso8601(value: '2026-02-17T07:30:00-03:00')->toIso8601(); # 2026-02-17T10:30:00.000000+00:00
Utc::fromIso8601(value: '2026-02-17 10:30:00')->toIso8601();       # 2026-02-17T10:30:00.000000+00:00
```

As the second line shows, the form that databases return, with a space and no offset, is read as UTC.

Raises `InvalidUtc` when the text is not valid.

#### Utc::fromInstant

Creates the moment of an `Instant` of [tiny-blocks/time](https://github.com/tiny-blocks/time).

```php
$paidAt = Instant::fromString(value: '2026-02-17T07:30:00.25-03:00');
Utc::fromInstant(instant: $paidAt)->toIso8601(); # 2026-02-17T10:30:00.250000+00:00
```

#### Utc::toInstant

Returns the same moment, as an `Instant`.

```php
$dueAt = Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00')->toInstant()->plusMonths(months: 1);
$dueAt->toIso8601(); # 2026-03-17T10:30:00+00:00
```

#### Utc::toIso8601

Returns the text, always with six fractional digits.

```php
Utc::fromIso8601(value: '2026-02-17T10:30:00.5+00:00')->toIso8601(); # 2026-02-17T10:30:00.500000+00:00
```

#### Utc::toJson

Returns the same text as JSON.

```php
Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00')->toJson(); # "2026-02-17T10:30:00.000000+00:00"
```

### Ordinal

The interface of an integer with an order. [AggregateVersion](#aggregateversion), [ModelVersion](#modelversion), and
[Revision](#revision) implement it. Implement it in a type of your own, and use [OrdinalBehavior](#ordinalbehavior) to
compare its values.

#### Ordinal::value

Returns the integer that gives the order.

```php
Revision::of(value: 2)->value(); # 2
```

### OrdinalBehavior

The trait that compares two values of the same type that implements [Ordinal](#ordinal).

#### OrdinalBehavior::isAfter

Tells whether this value is greater than the other.

```php
AggregateVersion::of(value: 5)->isAfter(other: AggregateVersion::first()); # true
```

#### OrdinalBehavior::isBefore

Tells whether this value is lower than the other.

```php
AggregateVersion::of(value: 5)->isBefore(other: AggregateVersion::first()); # false
```

## FAQ

### 01. What is the difference between AggregateVersion and ModelVersion?

[AggregateVersion](#aggregateversion) counts the events of one instance and serves to detect concurrent writes.
[ModelVersion](#modelversion) is the version of the class, the same for all instances, and tells which shape a stored
state has.

### 02. Should a domain event carry the aggregate identity, its type, or its version?

No. The [EventRecord](#eventrecord) already carries them. Add an identity to the event only when it is part of the fact,
such as the identity of another aggregate. A method that writes the event as an array or JSON does not belong in it
either. That is the work of the code that stores it.

### 03. Can I send a domain event to other systems without a translator?

You should not. Every change in the internal event would change what the consumers receive, and nothing would warn you.
Write the translator even when both events have the same fields.

### 04. Do the events work with a PSR-14 dispatcher?

Yes. PSR-14 accepts any object as an event, so pass `$record->event` to the dispatcher.

### 05. How are these types written in JSON?

`json_encode` and [tiny-blocks/mapper](https://github.com/tiny-blocks/mapper), installed with this library, write the
same structure. The `toJson` of each type returns it as text.

| Type                                           | JSON                                                   |
|------------------------------------------------|--------------------------------------------------------|
| `EventType`                                    | Text.                                                  |
| `Utc`                                          | ISO 8601 text, with microseconds.                      |
| `Revision`, `ModelVersion`, `AggregateVersion` | Integer.                                               |
| `EventRecords`                                 | A list with one object per record, the event included. |

A single record is the exception, as [EventRecords::toJson](#eventrecordstojson) explains. For the identities, use
[JsonIdentityBehavior](#jsonidentitybehavior).

## License

**Building Blocks** is licensed under [MIT](LICENSE).

## Contributing

Please follow the [contributing guidelines](https://github.com/tiny-blocks/.github/blob/main/CONTRIBUTING.md) to
contribute to the project.
