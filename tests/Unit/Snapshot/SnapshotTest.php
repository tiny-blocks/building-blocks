<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Snapshot;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\AppointmentId;
use Test\TinyBlocks\BuildingBlocks\Models\AppointmentSlot;
use Test\TinyBlocks\BuildingBlocks\Models\Cart;
use Test\TinyBlocks\BuildingBlocks\Models\CartId;
use Test\TinyBlocks\BuildingBlocks\Models\CartWithLogger;
use Test\TinyBlocks\BuildingBlocks\Models\CouponCode;
use Test\TinyBlocks\BuildingBlocks\Models\Subscription;
use Test\TinyBlocks\BuildingBlocks\Models\VersionedMembershipId;
use Test\TinyBlocks\BuildingBlocks\Models\VisitId;
use Test\TinyBlocks\BuildingBlocks\Models\Wallet;
use Test\TinyBlocks\BuildingBlocks\Models\WalletId;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\Revision;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\BuildingBlocks\Uuid;

final class SnapshotTest extends TestCase
{
    public function testFromAggregateCapturesCreatedAt(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-3'));

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @Then the createdAt timestamp is set */
        self::assertInstanceOf(Utc::class, $snapshot->createdAt());
    }

    public function testFromAggregateCapturesAggregateId(): void
    {
        /** @Given a cart with a known identity */
        $cart = Cart::blank(identity: new CartId(value: 'cart-id-42'));

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @Then the aggregate id reflects the identity value */
        self::assertSame('cart-id-42', $snapshot->aggregateId());
    }

    public function testSnapshotStateIncludesDomainFields(): void
    {
        /** @Given a blank cart with a logger */
        $cart = CartWithLogger::blank(identity: new CartId(value: 'cart-logger-2'));

        /** @When adding a product */
        $cart->addProduct(productId: 'prod-snapshot');

        /** @Then the snapshot state includes the domain fields */
        self::assertSame(['prod-snapshot'], $cart->snapshotState()['productIds']);
    }

    public function testFromAggregateCapturesAggregateType(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-1'));

        /** @And a product added */
        $cart->addProduct(productId: 'prod-1');

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @Then the aggregate type matches the aggregate's short class name */
        self::assertSame('Cart', $snapshot->aggregateType());
    }

    public function testEqualsReturnsFalseWhenAnyFieldDiffers(): void
    {
        /** @Given an aggregate version at its first value */
        $aggregateVersion = AggregateVersion::first();

        /** @And a known creation timestamp */
        $createdAt = Utc::now();

        /** @And the first snapshot with type Cart */
        $first = Snapshot::restore(
            aggregateType: 'Cart',
            createdAt: $createdAt,
            aggregateId: 'cart-1',
            aggregateState: [],
            aggregateVersion: $aggregateVersion
        );

        /** @And the second snapshot with type Order */
        $second = Snapshot::restore(
            aggregateType: 'Order',
            createdAt: $createdAt,
            aggregateId: 'cart-1',
            aggregateState: [],
            aggregateVersion: $aggregateVersion
        );

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testFromAggregateCapturesAggregateVersion(): void
    {
        /** @Given a cart with two products added */
        $cart = Cart::withProducts(count: 2, cartId: new CartId(value: 'cart-2'));

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @Then the aggregate version is captured */
        self::assertSame(2, $snapshot->aggregateVersion()->value);
    }

    public function testFromAggregateCarriesDomainFieldsInState(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-4'));

        /** @And a product added */
        $cart->addProduct(productId: 'prod-x');

        /** @When taking a snapshot */
        $state = Snapshot::fromAggregate(aggregate: $cart)->aggregateState();

        /** @Then the state carries the domain fields */
        self::assertSame(['prod-x'], $state['productIds']);
    }

    public function testFromAggregateStateOmitsAggregateVersion(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-6'));

        /** @And a product added */
        $cart->addProduct(productId: 'prod-x');

        /** @When taking a snapshot */
        $state = Snapshot::fromAggregate(aggregate: $cart)->aggregateState();

        /** @Then the aggregate version is not duplicated into the state */
        self::assertArrayNotHasKey('aggregateVersion', $state);
    }

    #[DataProvider('identityValuesOfTheAggregate')]
    public function testBelongsToWhenNoFieldDiffersThenReturnsTrue(mixed $aggregateId, Identity $identity): void
    {
        /** @Given a snapshot restored with a captured identity value */
        $snapshot = Snapshot::restore(
            aggregateType: 'Membership',
            createdAt: Utc::now(),
            aggregateId: $aggregateId,
            aggregateState: [],
            aggregateVersion: AggregateVersion::first()
        );

        /** @When asking whether it belongs to the identity */
        $belongs = $snapshot->belongsTo(identity: $identity);

        /** @Then it does */
        self::assertTrue($belongs);
    }

    public function testFromAggregateStateOmitsRecordedEventsBuffer(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-5'));

        /** @And a product added */
        $cart->addProduct(productId: 'prod-x');

        /** @When taking a snapshot */
        $state = Snapshot::fromAggregate(aggregate: $cart)->aggregateState();

        /** @Then the transient recording buffer is not part of the persisted state */
        self::assertArrayNotHasKey('recordedEvents', $state);
    }

    public function testRoundTripThroughSnapshotRestoresDomainState(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-7');

        /** @And a blank cart */
        $original = Cart::blank(identity: $cartId);

        /** @And a product added */
        $original->addProduct(productId: 'prod-roundtrip');

        /** @And a snapshot taken */
        $snapshot = Snapshot::fromAggregate(aggregate: $original);

        /** @When reconstituting from the snapshot */
        $reconstituted = Cart::reconstitute(records: [], identity: $cartId, snapshot: $snapshot);

        /** @Then the reconstituted aggregate carries the same domain state */
        self::assertSame(['prod-roundtrip'], $reconstituted->productIds());
    }

    public function testSnapshotStateExcludesInfrastructureProperty(): void
    {
        /** @Given a blank cart with a logger */
        $cart = CartWithLogger::blank(identity: new CartId(value: 'cart-logger-1'));

        /** @When adding a product (which also writes to the log buffer) */
        $cart->addProduct(productId: 'prod-1');

        /** @Then the snapshot state does not contain the log buffer */
        self::assertArrayNotHasKey('logBuffer', $cart->snapshotState());
    }

    #[DataProvider('identityValuesOfAnotherAggregate')]
    public function testBelongsToWhenOneFieldDiffersThenReturnsFalse(mixed $aggregateId, Identity $identity): void
    {
        /** @Given a snapshot restored with a captured identity value */
        $snapshot = Snapshot::restore(
            aggregateType: 'Membership',
            createdAt: Utc::now(),
            aggregateId: $aggregateId,
            aggregateState: [],
            aggregateVersion: AggregateVersion::first()
        );

        /** @When asking whether it belongs to the identity */
        $belongs = $snapshot->belongsTo(identity: $identity);

        /** @Then it does not */
        self::assertFalse($belongs);
    }

    public function testEqualsReturnsTrueForIdenticallyBuiltSnapshots(): void
    {
        /** @Given an aggregate version at its first value */
        $aggregateVersion = AggregateVersion::first();

        /** @And a known creation timestamp */
        $createdAt = Utc::now();

        /** @And the first snapshot built from those fields */
        $first = Snapshot::restore(
            aggregateType: 'Cart',
            createdAt: $createdAt,
            aggregateId: 'cart-1',
            aggregateState: ['productIds' => []],
            aggregateVersion: $aggregateVersion
        );

        /** @And the second snapshot built from the same fields */
        $second = Snapshot::restore(
            aggregateType: 'Cart',
            createdAt: $createdAt,
            aggregateId: 'cart-1',
            aggregateState: ['productIds' => []],
            aggregateVersion: $aggregateVersion
        );

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testFromAggregateWhenParentHidesPublicPropertyThenKeysItByItsClass(): void
    {
        /** @Given a subscription whose public currency repeats a private name of the parent class */
        $subscription = Subscription::blank(identity: new CartId(value: 'sub-1'));

        /** @And the key of its own currency */
        $ownCurrency = sprintf('%s::currency', Subscription::class);

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $subscription);

        /** @Then both currencies are captured, and the computed kind is not */
        self::assertEquals(
            ['id' => $subscription->identity(), 'seats' => 2, 'currency' => 'EUR', $ownCurrency => 'USD'],
            $snapshot->aggregateState()
        );
    }

    public function testFromAggregateWhenHierarchyHasPrivateStateThenCapturesEveryClass(): void
    {
        /** @Given an identity for a wallet whose private state is spread over three classes */
        $walletId = new WalletId(value: Uuid::from(value: '0190b9a4-7a2c-7000-8000-000000000001'));

        /** @And the wallet */
        $wallet = Wallet::blank(identity: $walletId);

        /** @And one deposit */
        $wallet->deposit(amount: 50);

        /** @And the key of the label that the concrete class repeats */
        $personalLabel = sprintf('%s::label', Wallet::class);

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $wallet);

        /** @Then every initialized property is captured, and a repeated name is keyed by its class */
        self::assertSame(
            [
                'id'               => $walletId,
                'label'            => 'shared',
                'balance'          => 50,
                $personalLabel     => 'personal',
                'versionInHandler' => 0,
                'movements'        => 1
            ],
            $snapshot->aggregateState()
        );
    }

    public function testFromAggregateWhenPrivatePropertyIsInitializedLaterThenCapturesIt(): void
    {
        /** @Given a wallet */
        $wallet = Wallet::blank(
            identity: new WalletId(value: Uuid::from(value: '0190b9a4-7a2c-7000-8000-000000000001'))
        );

        /** @And a nickname given to it */
        $wallet->rename(nickname: 'travel');

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $wallet);

        /** @Then the nickname is captured */
        self::assertSame($wallet->nickname(), $snapshot->aggregateState()['nickname']);
    }

    public function testFromAggregateWithOverriddenSnapshotStateExcludesInfrastructureProperty(): void
    {
        /** @Given a blank cart with a logger */
        $cart = CartWithLogger::blank(identity: new CartId(value: 'cart-logger-3'));

        /** @When adding a product and taking a snapshot */
        $cart->addProduct(productId: 'prod-x');

        /** @Then the snapshot does not carry the log buffer in the aggregate state */
        self::assertArrayNotHasKey('logBuffer', Snapshot::fromAggregate(aggregate: $cart)->aggregateState());
    }

    public static function identityValuesOfTheAggregate(): array
    {
        return [
            'same text'                        => ['SUMMER', new CouponCode(value: 'SUMMER')],
            'null'                             => [null, new CouponCode(value: 'SUMMER')],
            'the identity itself'              => [new CouponCode(value: 'SUMMER'), new CouponCode(value: 'SUMMER')],
            'fields in another order'          => [
                ['aggregateVersion' => 3, 'tenantId' => 'acme'],
                new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 3)
            ],
            'number returned as text'          => [
                ['tenantId' => 'acme', 'aggregateVersion' => '3'],
                new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 3)
            ],
            'missing field'                    => [
                ['tenantId' => 'acme'],
                new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 3)
            ],
            'same nested compound'             => [
                ['number' => 1, 'appointmentId' => ['tenantId' => 'acme', 'appointmentId' => 'a-1']],
                new VisitId(number: 1, appointmentId: new AppointmentId(tenantId: 'acme', appointmentId: 'a-1'))
            ],
            'nested field written as an array' => [
                ['revision' => ['value' => 2], 'tenantId' => 'acme', 'practitionerId' => 1],
                new AppointmentSlot(revision: Revision::of(value: 2), tenantId: 'acme', practitionerId: 1)
            ]
        ];
    }

    public static function identityValuesOfAnotherAggregate(): array
    {
        return [
            'another text'            => ['WINTER', new CouponCode(value: 'SUMMER')],
            'numeric look-alike'      => ['1e3', new CouponCode(value: '1000')],
            'second field differs'    => [
                ['tenantId' => 'acme', 'aggregateVersion' => 4],
                new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 3)
            ],
            'value object differs'    => [
                ['revision' => 3, 'tenantId' => 'acme', 'practitionerId' => 1],
                new AppointmentSlot(revision: Revision::of(value: 2), tenantId: 'acme', practitionerId: 1)
            ],
            'nested compound differs' => [
                ['number' => 1, 'appointmentId' => ['tenantId' => 'globex', 'appointmentId' => 'a-1']],
                new VisitId(number: 1, appointmentId: new AppointmentId(tenantId: 'acme', appointmentId: 'a-1'))
            ]
        ];
    }
}
