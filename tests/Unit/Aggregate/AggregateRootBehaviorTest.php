<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Aggregate;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\Cart;
use Test\TinyBlocks\BuildingBlocks\Models\CartId;
use Test\TinyBlocks\BuildingBlocks\Models\Order;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\Shipment;
use Test\TinyBlocks\BuildingBlocks\Models\ShipmentId;
use Test\TinyBlocks\BuildingBlocks\Models\Turnstile;
use Test\TinyBlocks\BuildingBlocks\Models\TurnstileId;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;

final class AggregateRootBehaviorTest extends TestCase
{
    public function testAggregateTypeForOutboxAggregate(): void
    {
        /** @Given an Order aggregate */
        $order = Order::place(item: 'lamp', orderId: new OrderId(value: 'ord-2'));

        /** @When retrieving the aggregate type */
        $aggregateType = $order->aggregateType();

        /** @Then it matches the short class name */
        self::assertSame('Order', $aggregateType);
    }

    public function testModelVersionReflectsDeclaredValue(): void
    {
        /** @Given an aggregate with model version 1 */
        $cart = Cart::blank(identity: new CartId(value: 'cart-2'));

        /** @When retrieving the model version */
        $version = $cart->modelVersion();

        /** @Then the version reflects the declared value */
        self::assertSame(1, $version->value);
    }

    public function testAggregateTypeForEventSourcedAggregate(): void
    {
        /** @Given a Cart aggregate */
        $cart = Cart::blank(identity: new CartId(value: 'cart-3'));

        /** @When retrieving the aggregate type */
        $aggregateType = $cart->aggregateType();

        /** @Then it matches the short class name */
        self::assertSame('Cart', $aggregateType);
    }

    public function testAggregateVersionIsZeroForBlankAggregate(): void
    {
        /** @Given a freshly instantiated aggregate with no events */
        $cart = Cart::blank(identity: new CartId(value: 'cart-1'));

        /** @When retrieving the aggregate version */
        $aggregateVersion = $cart->aggregateVersion();

        /** @Then it is zero */
        self::assertSame(0, $aggregateVersion->value);
    }

    public function testModelVersionDefaultsToZeroWhenUndefined(): void
    {
        /** @Given an aggregate with the default model version */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-1'));

        /** @When retrieving the model version */
        $version = $order->modelVersion();

        /** @Then the default is zero */
        self::assertSame(0, $version->value);
    }

    public function testPushAfterReconstituteAdvancesVersionByOne(): void
    {
        /** @Given an Order reconstituted with a persisted aggregate version of 5 */
        $order = Order::reconstitutePartial(
            identity: new OrderId(value: 'ord-4'),
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @When pushing a new event */
        $order->ship(carrier: 'FedEx');

        /** @Then the aggregate version advances by one */
        self::assertSame(6, $order->aggregateVersion()->value);
    }

    public function testPullDrainsRecordedEventsAndClearsTheBuffer(): void
    {
        /** @Given an order with a recorded event */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-pull'));

        /** @When pulling the recorded events */
        $pulled = $order->pullEvents();

        /** @Then the pulled batch holds the recorded event */
        self::assertSame(1, $pulled->count());

        /** @And the aggregate buffer is now empty */
        self::assertTrue($order->peekEvents()->isEmpty());
    }

    public function testLoadedVersionWhenAggregateIsNewThenReturnsZero(): void
    {
        /** @Given an order that was never stored */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-1'));

        /** @When retrieving the version it was loaded with */
        $loadedVersion = $order->loadedVersion();

        /** @Then it is zero */
        self::assertSame(0, $loadedVersion->value);
    }

    public function testReconstitutedAggregateVersionMatchesPersistedValue(): void
    {
        /** @Given an Order reconstituted with a persisted aggregate version of 5 */
        $order = Order::reconstitutePartial(
            identity: new OrderId(value: 'ord-3'),
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @When retrieving the aggregate version */
        $aggregateVersion = $order->aggregateVersion();

        /** @Then it matches the persisted value */
        self::assertSame(5, $aggregateVersion->value);
    }

    public function testLoadedVersionWhenEventsWerePulledThenReturnsTheCurrentVersion(): void
    {
        /** @Given a new order with one event */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-1'));

        /** @And its events pulled by a save */
        $order->pullEvents();

        /** @When retrieving the version it was loaded with */
        $loadedVersion = $order->loadedVersion();

        /** @Then it is the version that was saved */
        self::assertSame(1, $loadedVersion->value);
    }

    public function testAggregateTypeWhenOutboxAggregateOverridesItThenRecordCarriesIt(): void
    {
        /** @Given a shipment whose type does not depend on its class name */
        $shipment = Shipment::dispatch(id: new ShipmentId(value: 'shp-1'));

        /** @When inspecting its recorded event */
        $record = $shipment->peekEvents()->first();

        /** @Then the record carries the overridden type */
        self::assertSame('Delivery', $record->aggregateType);
    }

    public function testAggregateTypeWhenEventSourcedAggregateOverridesItThenRecordCarriesIt(): void
    {
        /** @Given a turnstile whose type does not depend on its class name */
        $turnstile = Turnstile::blank(identity: new TurnstileId(value: 'gate-1'));

        /** @And a push */
        $turnstile->push();

        /** @When inspecting its recorded event */
        $record = $turnstile->peekEvents()->first();

        /** @Then the record carries the overridden type */
        self::assertSame('Gate', $record->aggregateType);
    }

    public function testLoadedVersionWhenEventSourcedAggregateRecordsEventThenReturnsTheReplayedOne(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-1');

        /** @And a cart rebuilt from two records */
        $cart = Cart::reconstitute(
            records: Cart::withProducts(count: 2, cartId: $cartId)->peekEvents(),
            identity: $cartId
        );

        /** @And another product */
        $cart->addProduct(productId: 'prod-3');

        /** @When retrieving the version it was loaded with */
        $loadedVersion = $cart->loadedVersion();

        /** @Then it is the version of the last replayed record */
        self::assertSame(2, $loadedVersion->value);
    }

    public function testLoadedVersionWhenReconstitutedAggregateRecordsEventsThenReturnsTheStoredOne(): void
    {
        /** @Given an order loaded at version 7 */
        $order = Order::reconstitutePartial(
            identity: new OrderId(value: 'ord-1'),
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 7)
        );

        /** @And a first shipping */
        $order->ship(carrier: 'DHL');

        /** @And a second shipping */
        $order->ship(carrier: 'UPS');

        /** @When retrieving the version it was loaded with */
        $loadedVersion = $order->loadedVersion();

        /** @Then it is still the version that was stored */
        self::assertSame(7, $loadedVersion->value);
    }
}
