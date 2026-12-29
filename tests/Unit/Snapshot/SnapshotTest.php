<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Snapshot;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Test\TinyBlocks\BuildingBlocks\Models\AppointmentId;
use Test\TinyBlocks\BuildingBlocks\Models\AppointmentSlot;
use Test\TinyBlocks\BuildingBlocks\Models\Campaign;
use Test\TinyBlocks\BuildingBlocks\Models\Cart;
use Test\TinyBlocks\BuildingBlocks\Models\CartId;
use Test\TinyBlocks\BuildingBlocks\Models\CartWithLogger;
use Test\TinyBlocks\BuildingBlocks\Models\ConsignmentId;
use Test\TinyBlocks\BuildingBlocks\Models\CouponCode;
use Test\TinyBlocks\BuildingBlocks\Models\DepotParcelId;
use Test\TinyBlocks\BuildingBlocks\Models\ForeignUuid;
use Test\TinyBlocks\BuildingBlocks\Models\ParcelId;
use Test\TinyBlocks\BuildingBlocks\Models\Playlist;
use Test\TinyBlocks\BuildingBlocks\Models\PlaylistId;
use Test\TinyBlocks\BuildingBlocks\Models\RenewedCampaign;
use Test\TinyBlocks\BuildingBlocks\Models\SeasonalCampaign;
use Test\TinyBlocks\BuildingBlocks\Models\Subscription;
use Test\TinyBlocks\BuildingBlocks\Models\TicketId;
use Test\TinyBlocks\BuildingBlocks\Models\VersionedMembershipId;
use Test\TinyBlocks\BuildingBlocks\Models\VisitId;
use Test\TinyBlocks\BuildingBlocks\Models\Wallet;
use Test\TinyBlocks\BuildingBlocks\Models\WalletId;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\Revision;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;
use TinyBlocks\Uuid\AnyUuid;

final class SnapshotTest extends TestCase
{
    public function testFromAggregateCapturesCreatedAt(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-3'));

        /** @And the moment before the snapshot */
        $before = Utc::now()->toIso8601();

        /** @When taking a snapshot */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @Then the snapshot is not stamped before that moment */
        self::assertGreaterThanOrEqual($before, $snapshot->createdAt()->toIso8601());

        /** @And it is not stamped after the current one */
        self::assertLessThanOrEqual(Utc::now()->toIso8601(), $snapshot->createdAt()->toIso8601());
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

    public function testSnapshotStateWhenAggregateIsLazyThenInitializesIt(): void
    {
        /** @Given a playlist that is loaded only when one of its properties is read */
        $playlist = new ReflectionClass(objectOrClass: Playlist::class)->newLazyGhost(
            initializer: static function (Playlist $playlist): void {
                $playlist->__construct(id: new PlaylistId(value: 'list-1'), title: 'morning run');
            }
        );

        /** @When reading the state to keep */
        $state = $playlist->snapshotState();

        /** @Then the playlist was loaded */
        self::assertSame('morning run', $state['title']);
    }

    public function testSnapshotStateWhenHookedPropertyHasNoValueThenLeavesItOut(): void
    {
        /** @Given a playlist without a title */
        $playlist = Playlist::blank(identity: new PlaylistId(value: 'list-1'));

        /** @When reading the state to keep */
        $state = $playlist->snapshotState();

        /** @Then the title is not part of it */
        self::assertArrayNotHasKey('title', $state);
    }

    public function testSnapshotStateWhenPropertyHasGetHookThenKeepsTheStoredValue(): void
    {
        /** @Given a playlist whose title is displayed with an uppercase letter, and whose kind is computed */
        $playlist = new Playlist(id: new PlaylistId(value: 'list-1'), title: 'morning run');

        /** @When reading the state to keep */
        $state = $playlist->snapshotState();

        /** @Then it has the stored title and no computed property */
        self::assertSame(['id' => $playlist->identity(), 'title' => 'morning run'], $state);
    }

    public function testSnapshotStateWhenParentAlsoUsesTheTraitThenLeavesOutItsBuffer(): void
    {
        /** @Given a campaign that uses the trait, like its parent class, which created its own buffer */
        $campaign = new RenewedCampaign(id: new TicketId(value: 'campaign-1'));

        /** @When reading the state to keep */
        $state = $campaign->snapshotState();

        /** @Then it has only the properties of the campaign */
        self::assertSame(['id' => $campaign->identity(), 'name' => 'base'], $state);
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
        $walletId = new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'));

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

    public function testMappedSnapshotWhenMicrosecondsArePreservedThenItsStateKeepsThem(): void
    {
        /** @Given the period of a seminar, with microseconds */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:30:00.654321+00:00')
        );

        /** @And the instant when it was announced */
        $announcedAt = Instant::fromString(value: '2026-02-01T09:00:00.000007+00:00');

        /** @And a snapshot whose state holds both */
        $snapshot = Snapshot::restore(
            aggregateType: 'Seminar',
            createdAt: Utc::now(),
            aggregateId: 'tic-1',
            aggregateState: ['period' => $period, 'announcedAt' => $announcedAt],
            aggregateVersion: AggregateVersion::first()
        );

        /** @When the mapper writes the snapshot with microseconds */
        $written = Mapper::create()->toArray(
            source: $snapshot,
            configuration: Configuration::default()->preservingMicroseconds()
        );

        /** @Then the instant and both ends of the period have their fraction */
        self::assertSame(
            [
                'period'      => [
                    'from' => '2026-02-17T10:30:00.123456+00:00',
                    'to'   => '2026-02-17T11:30:00.654321+00:00'
                ],
                'announcedAt' => '2026-02-01T09:00:00.000007+00:00'
            ],
            $written['aggregateState']
        );
    }

    public function testSnapshotStateWhenPropertyIsRedeclaredTwiceThenKeysItByEachClass(): void
    {
        /** @Given a campaign whose name is private in the base class and redeclared by the two classes below it */
        $campaign = SeasonalCampaign::blank(identity: new TicketId(value: 'campaign-1'));

        /** @And the key of the first redeclaration */
        $firstName = sprintf('%s::name', Campaign::class);

        /** @And the key of the second one */
        $secondName = sprintf('%s::name', SeasonalCampaign::class);

        /** @When reading the state to keep */
        $state = $campaign->snapshotState();

        /** @Then the plain name belongs to the class that uses the trait */
        self::assertSame(
            ['name' => 'base', 'id' => $campaign->identity(), $secondName => 'summer', $firstName => 'summer'],
            $state
        );
    }

    public function testFromAggregateWhenPrivatePropertyIsInitializedLaterThenCapturesIt(): void
    {
        /** @Given a wallet */
        $wallet = Wallet::blank(
            identity: new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'))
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
            ],
            'UUID in uppercase'                => [
                '0190B9A4-7A2C-7000-8000-00000000000A',
                new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'identity in uppercase'            => [
                '0190b9a4-7a2c-7000-8000-00000000000a',
                new CouponCode(value: '0190B9A4-7A2C-7000-8000-00000000000A')
            ],
            'foreign UUID as its bytes'        => [
                (string)hex2bin('0190b9a47a2c7000800000000000000a'),
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'foreign UUID as text'             => [
                '0190b9a4-7a2c-7000-8000-00000000000a',
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'foreign UUID without hyphens'     => [
                '0190B9A47A2C7000800000000000000A',
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'text of an identity by fields'    => [
                '0190B9A4-7A2C-7000-8000-00000000000A',
                new ConsignmentId(value: new ForeignUuid(uuid: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'foreign UUID written by fields'   => [
                ['unwrapped' => null, 'uuid' => '0190b9a4-7a2c-7000-8000-00000000000a'],
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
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
            ],
            'foreign fields differ'   => [
                ['uuid' => '0190b9a4-7a2c-7000-8000-00000000000b', 'unwrapped' => null],
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'identity by fields'      => [
                '0190b9a4-7a2c-7000-8000-00000000000b',
                new ConsignmentId(value: new ForeignUuid(uuid: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'text and a UUID'         => [
                'SUMMER',
                new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'UUID and a text'         => ['0190b9a4-7a2c-7000-8000-00000000000a', new CouponCode(value: 'SUMMER')],
            'foreign bytes differ'    => [
                (string)hex2bin('0190b9a47a2c7000800000000000000b'),
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'foreign UUID differs'    => [
                '0190b9a4-7a2c-7000-8000-00000000000b',
                new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a'))
            ],
            'nested UUID differs'     => [
                ['depot' => 'north', 'parcel' => '0190b9a4-7a2c-7000-8000-00000000000b'],
                new DepotParcelId(
                    depot: 'north',
                    parcel: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a')
                )
            ]
        ];
    }
}
