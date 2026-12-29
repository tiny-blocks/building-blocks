<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Aggregate;

use DomainException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\BonusGranted;
use Test\TinyBlocks\BuildingBlocks\Models\Cart;
use Test\TinyBlocks\BuildingBlocks\Models\CartId;
use Test\TinyBlocks\BuildingBlocks\Models\CartWithoutHandler;
use Test\TinyBlocks\BuildingBlocks\Models\CharityRaffle;
use Test\TinyBlocks\BuildingBlocks\Models\ConcertTicket;
use Test\TinyBlocks\BuildingBlocks\Models\CouponCode;
use Test\TinyBlocks\BuildingBlocks\Models\ExplicitCart;
use Test\TinyBlocks\BuildingBlocks\Models\HouseDoorbell;
use Test\TinyBlocks\BuildingBlocks\Models\LoyaltyCard;
use Test\TinyBlocks\BuildingBlocks\Models\LoyaltyCardId;
use Test\TinyBlocks\BuildingBlocks\Models\Order;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\OrderPlaced;
use Test\TinyBlocks\BuildingBlocks\Models\PointsEarned;
use Test\TinyBlocks\BuildingBlocks\Models\ProductAdded;
use Test\TinyBlocks\BuildingBlocks\Models\Seminar;
use Test\TinyBlocks\BuildingBlocks\Models\TicketId;
use Test\TinyBlocks\BuildingBlocks\Models\Turnstile;
use Test\TinyBlocks\BuildingBlocks\Models\TurnstileId;
use Test\TinyBlocks\BuildingBlocks\Models\Voucher;
use Test\TinyBlocks\BuildingBlocks\Models\Wallet;
use Test\TinyBlocks\BuildingBlocks\Models\WalletId;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Exceptions\EventHandlerMethodNotFound;
use TinyBlocks\BuildingBlocks\Exceptions\EventRecordedByHandler;
use TinyBlocks\BuildingBlocks\Exceptions\EventStreamIdentityMismatch;
use TinyBlocks\BuildingBlocks\Exceptions\EventStreamOutOfOrder;
use TinyBlocks\BuildingBlocks\Exceptions\NoEventHandlerRegistered;
use TinyBlocks\BuildingBlocks\Exceptions\SnapshotIdentityMismatch;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Collection\Order as SortOrder;
use TinyBlocks\Uuid\AnyUuid;

final class EventSourcingRootBehaviorTest extends TestCase
{
    public function testReconstituteReplaysEventsInOrder(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-6');

        /** @And a cart with two products added */
        $original = Cart::withProducts(count: 2, cartId: $cartId);

        /** @When reconstituting from the event stream */
        $reconstituted = Cart::reconstitute(records: $original->peekEvents(), identity: $cartId);

        /** @Then the replayed state preserves event order */
        self::assertSame(['prod-1', 'prod-2'], $reconstituted->productIds());
    }

    public function testBlankAggregateCarriesTheGivenIdentity(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-1c');

        /** @When creating a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @Then the aggregate exposes the given identity */
        self::assertSame($cartId, $cart->identity());
    }

    public function testDomainOperationAppendsToRecordedEvents(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-4'));

        /** @When adding a product */
        $cart->addProduct(productId: 'prod-1');

        /** @Then one event is recorded */
        self::assertSame(1, $cart->peekEvents()->count());
    }

    public function testExplicitCartThrowsForUnregisteredEvent(): void
    {
        /** @Given an ExplicitCart identity */
        $cartId = new CartId(value: 'cart-explicit-err');

        /** @And an OrderPlaced record from a foreign aggregate */
        $orderRecords = Order::place(item: 'book', orderId: new OrderId(value: 'cart-explicit-err'))->peekEvents();

        /** @Then an exception naming the unregistered event is thrown */
        $this->expectException(NoEventHandlerRegistered::class);
        $this->expectExceptionMessage(
            sprintf(
                'No handler registered for event <%s> in aggregate <%s>.',
                OrderPlaced::class,
                ExplicitCart::class
            )
        );

        /** @When reconstituting ExplicitCart from the OrderPlaced records */
        ExplicitCart::reconstitute(records: $orderRecords, identity: $cartId);
    }

    public function testRevisionOverrideIsCarriedOnEventRecord(): void
    {
        /** @Given a blank ExplicitCart */
        $cart = ExplicitCart::blank(identity: new CartId(value: 'cart-explicit-2'));

        /** @When adding a v2 product whose event overrides revision */
        $cart->addProductV2(quantity: 3, productId: 'prod-v2');

        /** @Then the recorded event carries revision 2 */
        self::assertSame(2, $cart->peekEvents()->first()->revision->value);
    }

    public function testDomainOperationAdvancesAggregateVersion(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-3'));

        /** @When adding a product */
        $cart->addProduct(productId: 'prod-1');

        /** @And adding a second product */
        $cart->addProduct(productId: 'prod-2');

        /** @Then the aggregate version equals the number of events */
        self::assertSame(2, $cart->aggregateVersion()->value);
    }

    public function testBlankAggregateStartsWithEmptyDomainState(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-1b');

        /** @When creating a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @Then the aggregate's domain state is empty */
        self::assertSame([], $cart->productIds());
    }

    public function testBlankAggregateStartsWithNoRecordedEvents(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-1d');

        /** @When creating a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @Then the recorded events buffer is empty */
        self::assertTrue($cart->peekEvents()->isEmpty());
    }

    public function testFirstRecordedEventCarriesEnvelopeMetadata(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-5');

        /** @And a blank cart initialized */
        $cart = Cart::blank(identity: $cartId);

        /** @And a product added to the cart */
        $cart->addProduct(productId: 'prod-abc');

        /** @When inspecting the first recorded event */
        $record = $cart->peekEvents()->first();

        /** @Then the envelope carries the expected metadata */
        self::assertSame('ProductAdded', $record->eventType->value);
        self::assertSame(1, $record->revision->value);
        self::assertSame(1, $record->aggregateVersion->value);
        self::assertSame('Cart', $record->aggregateType);
        self::assertInstanceOf(ProductAdded::class, $record->event);
        self::assertSame($cartId, $record->aggregateId);
        self::assertSame('prod-abc', $record->event->productId);
    }

    public function testReconstituteWhenStreamHasGapThenAcceptsIt(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-gap');

        /** @And its stream without the second event */
        $records = Cart::withProducts(count: 3, cartId: $cartId)->peekEvents()->filter(
            predicates: static fn($record): bool => $record->aggregateVersion->value !== 2
        );

        /** @When reconstituting from that stream */
        $cart = Cart::reconstitute(records: $records, identity: $cartId);

        /** @Then the remaining events are applied */
        self::assertSame(['prod-1', 'prod-3'], $cart->productIds());

        /** @And the aggregate version is the one of the last event */
        self::assertSame(3, $cart->aggregateVersion()->value);
    }

    public function testReconstitutedAggregateHasNoRecordedEvents(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-9');

        /** @And a cart with one product added */
        $original = Cart::withProducts(count: 1, cartId: $cartId);

        /** @When reconstituting from that event stream */
        $reconstituted = Cart::reconstitute(records: $original->peekEvents(), identity: $cartId);

        /** @Then the reconstituted aggregate has no fresh recorded events */
        self::assertTrue($reconstituted->peekEvents()->isEmpty());
    }

    public function testExplicitHandlerIsInvokedForRegisteredEvent(): void
    {
        /** @Given a blank ExplicitCart */
        $cart = ExplicitCart::blank(identity: new CartId(value: 'cart-explicit-1'));

        /** @When adding a product via the explicit handler path */
        $cart->addProduct(productId: 'prod-explicit');

        /** @Then the product appears in the aggregate state */
        self::assertSame(['prod-explicit'], $cart->productIds());
    }

    public function testDomainOperationAppliesStateFromEmittedEvent(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-2'));

        /** @When adding a product */
        $cart->addProduct(productId: 'prod-1');

        /** @Then the domain state reflects the event */
        self::assertSame(['prod-1'], $cart->productIds());
    }

    public function testReconstituteCombinesSnapshotWithLaterEvents(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-8c');

        /** @And a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @And a first product added */
        $cart->addProduct(productId: 'prod-1');

        /** @And a snapshot taken after the first product */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @And a second product added after the snapshot */
        $cart->addProduct(productId: 'prod-2');

        /** @And the records after the snapshot filtered out */
        $laterRecords = $cart->peekEvents()->filter(
            predicates: static fn($record): bool => $record->aggregateVersion->isAfter(
                other: $snapshot->aggregateVersion()
            )
        );

        /** @When reconstituting from the snapshot and the later records */
        $reconstituted = Cart::reconstitute(records: $laterRecords, identity: $cartId, snapshot: $snapshot);

        /** @Then the full state is restored */
        self::assertSame(['prod-1', 'prod-2'], $reconstituted->productIds());
    }

    public function testReconstituteFromSnapshotRestoresDomainState(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-8');

        /** @And a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @And a product added */
        $cart->addProduct(productId: 'prod-snapshot');

        /** @And a snapshot taken at that point */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @When reconstituting from the snapshot only */
        $reconstituted = Cart::reconstitute(records: [], identity: $cartId, snapshot: $snapshot);

        /** @Then the domain state is fully restored */
        self::assertSame(['prod-snapshot'], $reconstituted->productIds());
    }

    public function testReconstituteWithEmptyStreamYieldsBlankState(): void
    {
        /** @Given a cart identity and no events */
        $cartId = new CartId(value: 'cart-7');

        /** @When reconstituting with no events */
        $reconstituted = Cart::reconstitute(records: [], identity: $cartId);

        /** @Then the state matches a blank aggregate */
        self::assertSame([], $reconstituted->productIds());
    }

    public function testReconstituteThrowsWhenHandlerMethodIsMissing(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-10');

        /** @And a cart with one product added */
        $original = Cart::withProducts(count: 1, cartId: $cartId);

        /** @Then an exception pointing to the missing handler is thrown */
        $this->expectException(EventHandlerMethodNotFound::class);
        $this->expectExceptionMessage(
            sprintf(
                'Handler method <whenProductAdded> not found in aggregate <%s>.',
                CartWithoutHandler::class
            )
        );

        /** @When reconstituting an aggregate without the handler */
        CartWithoutHandler::reconstitute(records: $original->peekEvents(), identity: $cartId);
    }

    public function testBlankAggregateStartsWithInitialAggregateVersion(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-1');

        /** @When creating a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @Then the aggregate starts at aggregate version zero */
        self::assertSame(0, $cart->aggregateVersion()->value);
    }

    public function testReconstituteAdvancesAggregateVersionToLastEvent(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-6c');

        /** @And a cart with two products added */
        $original = Cart::withProducts(count: 2, cartId: $cartId);

        /** @When reconstituting from the event stream */
        $reconstituted = Cart::reconstitute(records: $original->peekEvents(), identity: $cartId);

        /** @Then the aggregate version equals the last event's */
        self::assertSame(2, $reconstituted->aggregateVersion()->value);
    }

    #[DataProvider('formsOfTheSameIdentity')]
    public function testReconstituteWhenRecordHasTheSameIdentityThenAppliesIt(
        Identity $aggregateId,
        CartId $cartId
    ): void {
        /** @Given a record whose identity has another form than the one of the cart */
        $record = EventRecord::from(
            event: new ProductAdded(productId: 'prod-1'),
            aggregateId: $aggregateId,
            aggregateType: 'Cart',
            aggregateVersion: AggregateVersion::first()
        );

        /** @When reconstituting the cart from it */
        $cart = Cart::reconstitute(records: [$record], identity: $cartId);

        /** @Then the event is applied */
        self::assertSame(['prod-1'], $cart->productIds());
    }

    public function testReconstituteWhenHandlerRecordsEventThenLeavesItPending(): void
    {
        /** @Given a loyalty card identity */
        $cardId = new LoyaltyCardId(value: 'card-1');

        /** @And a stored record whose handler records a bonus */
        $record = EventRecord::from(
            event: new PointsEarned(points: 100),
            aggregateId: $cardId,
            aggregateType: 'LoyaltyCard',
            aggregateVersion: AggregateVersion::of(value: 7)
        );

        /** @When reconstituting the card from it */
        $card = LoyaltyCard::reconstitute(records: [$record], identity: $cardId);

        /** @Then the card is at the version of the record */
        self::assertSame(7, $card->aggregateVersion()->value);

        /** @And the bonus waits in the buffer */
        self::assertInstanceOf(BonusGranted::class, $card->peekEvents()->first()->event);
    }

    public function testReconstituteWithEmptyStreamYieldsInitialAggregateVersion(): void
    {
        /** @Given a cart identity and no events */
        $cartId = new CartId(value: 'cart-7b');

        /** @When reconstituting with no events */
        $reconstituted = Cart::reconstitute(records: [], identity: $cartId);

        /** @Then the aggregate version remains at the initial value */
        self::assertSame(0, $reconstituted->aggregateVersion()->value);
    }

    public function testReconstituteFromSnapshotAppliesTheSnapshotAggregateVersion(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-8b');

        /** @And a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @And a product added */
        $cart->addProduct(productId: 'prod-snapshot');

        /** @And a snapshot taken at that point */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @When reconstituting from the snapshot only */
        $reconstituted = Cart::reconstitute(records: [], identity: $cartId, snapshot: $snapshot);

        /** @Then the aggregate version matches the snapshot's */
        self::assertSame(1, $reconstituted->aggregateVersion()->value);
    }

    public function testReconstituteWhenConcreteClassHasPrivateHandlerThenAppliesIt(): void
    {
        /** @Given a ticket identity */
        $ticketId = new TicketId(value: 'ticket-1');

        /** @And a ticket whose members are private under an abstract base class */
        $original = ConcertTicket::blank(identity: $ticketId);

        /** @And its issue */
        $original->issue();

        /** @When reconstituting it from its records */
        $ticket = ConcertTicket::reconstitute(records: $original->peekEvents(), identity: $ticketId);

        /** @Then the private handler ran */
        self::assertSame('TicketIssued', $ticket->status());
    }

    public function testDomainOperationWhenHandlerReadsVersionThenSeesThePreviousOne(): void
    {
        /** @Given a wallet */
        $wallet = Wallet::blank(
            identity: new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'))
        );

        /** @And a first deposit */
        $wallet->deposit(amount: 10);

        /** @When depositing again */
        $wallet->deposit(amount: 20);

        /** @Then the handler saw the version of the first event */
        self::assertSame(1, $wallet->versionInHandler());
    }

    public function testReconstitutePreservesEventOrderForDistinctivelyOrderedStream(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-6b');

        /** @And a blank cart */
        $original = Cart::blank(identity: $cartId);

        /** @And a product added named zebra */
        $original->addProduct(productId: 'zebra');

        /** @And a product added named apple */
        $original->addProduct(productId: 'apple');

        /** @And a product added named mango */
        $original->addProduct(productId: 'mango');

        /** @When reconstituting from the event stream */
        $reconstituted = Cart::reconstitute(records: $original->peekEvents(), identity: $cartId);

        /** @Then the replayed state preserves the exact insertion order */
        self::assertSame(['zebra', 'apple', 'mango'], $reconstituted->productIds());
    }

    public function testReconstituteWhenRecordRepeatsThenThrowsEventStreamOutOfOrder(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-repeated');

        /** @And its stream with one event */
        $records = Cart::withProducts(count: 1, cartId: $cartId)->peekEvents();

        /** @Then an exception naming both versions is thrown */
        $this->expectException(EventStreamOutOfOrder::class);
        $this->expectExceptionMessage(
            sprintf(
                'Event stream of aggregate <%s> is out of order: version <1> does not come after version <1>.',
                Cart::class
            )
        );

        /** @When reconstituting from a stream that carries the event twice */
        Cart::reconstitute(records: $records->merge(other: $records), identity: $cartId);
    }

    public function testReconstituteWhenHandlersAreRegisteredThenEndsAtTheLastVersion(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-registered');

        /** @And a cart with registered handlers */
        $original = ExplicitCart::blank(identity: $cartId);

        /** @And a first product */
        $original->addProduct(productId: 'prod-1');

        /** @And a second product */
        $original->addProduct(productId: 'prod-2');

        /** @When reconstituting from its records */
        $cart = ExplicitCart::reconstitute(records: $original->peekEvents(), identity: $cartId);

        /** @Then the aggregate version is the one of the last record */
        self::assertSame(2, $cart->aggregateVersion()->value);
    }

    public function testDomainOperationWhenHandlerPullsEventsThenOnlyItsOwnEventIsLeft(): void
    {
        /** @Given a loyalty card */
        $card = LoyaltyCard::blank(identity: new LoyaltyCardId(value: 'card-1'));

        /** @And a purchase */
        $card->earn(points: 10);

        /** @When closing the card, whose handler pulls the recorded events */
        $card->close();

        /** @Then the closing event is recorded with the second version */
        self::assertSame(
            [2],
            $card->peekEvents()
                ->map(transformations: static fn(EventRecord $record): int => $record->aggregateVersion->value)
                ->toArray()
        );
    }

    public function testReconstituteWhenStreamIsReversedThenThrowsEventStreamOutOfOrder(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-reversed');

        /** @And its two records, the latest first */
        $records = Cart::withProducts(count: 2, cartId: $cartId)->peekEvents()->sort(
            order: SortOrder::DESCENDING_KEY
        );

        /** @Then an exception indicating the wrong order is thrown */
        $this->expectException(EventStreamOutOfOrder::class);
        $this->expectExceptionMessage('version <1> does not come after version <2>.');

        /** @When reconstituting from that stream */
        Cart::reconstitute(records: $records, identity: $cartId);
    }

    public function testWhenHandlerRefusesEventThenVersionAdvancesOnlyForAcceptedEvents(): void
    {
        /** @Given a wallet */
        $wallet = Wallet::blank(
            identity: new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'))
        );

        /** @And a deposit that is accepted */
        $wallet->deposit(amount: 10);

        try {
            /** @And a deposit that the handler refuses */
            $wallet->deposit(amount: 5000);
        } catch (DomainException) {
            /** @When depositing again */
            $wallet->deposit(amount: 20);
        }

        /** @Then the recorded versions have no gap */
        self::assertSame(
            [1, 2],
            $wallet->peekEvents()
                ->map(transformations: static fn(EventRecord $record): int => $record->aggregateVersion->value)
                ->toArray()
        );

        /** @And the aggregate version is the one of the last accepted event */
        self::assertSame(2, $wallet->aggregateVersion()->value);
    }

    public function testReconstituteFromSnapshotWhenSubclassHasPrivateStateThenRestoresIt(): void
    {
        /** @Given a wallet identity */
        $walletId = new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'));

        /** @And a wallet whose balance is private to the concrete class */
        $wallet = Wallet::blank(identity: $walletId);

        /** @And one deposit */
        $wallet->deposit(amount: 50);

        /** @When reconstituting from its snapshot */
        $restored = Wallet::reconstitute(
            records: [],
            identity: $walletId,
            snapshot: Snapshot::fromAggregate(aggregate: $wallet)
        );

        /** @Then the balance is restored */
        self::assertSame(50, $restored->balance());
    }

    public function testReconstituteWhenSnapshotCoversRecordThenThrowsEventStreamOutOfOrder(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-covered');

        /** @And a cart with two products */
        $cart = Cart::withProducts(count: 2, cartId: $cartId);

        /** @And a snapshot that already covers both events */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @Then an exception indicating the wrong order is thrown */
        $this->expectException(EventStreamOutOfOrder::class);
        $this->expectExceptionMessage('version <1> does not come after version <2>.');

        /** @When reconstituting from the snapshot and the full stream */
        Cart::reconstitute(records: $cart->peekEvents(), identity: $cartId, snapshot: $snapshot);
    }

    public function testDomainOperationWhenHandlerIsAPrivateMethodNamedInTheMapThenAppliesIt(): void
    {
        /** @Given a doorbell whose base class maps the event to the name of its own private method */
        $doorbell = HouseDoorbell::blank(identity: new TicketId(value: 'door-1'));

        /** @When ringing it */
        $doorbell->ring();

        /** @Then the private method ran */
        self::assertSame(1, $doorbell->rings());
    }

    public function testReconstituteWhenApplySnapshotRenamesTheParameterThenRestoresTheState(): void
    {
        /** @Given a snapshot of a seminar, whose applySnapshot names its parameter in another way */
        $snapshot = Snapshot::restore(
            aggregateType: 'Seminar',
            createdAt: Utc::now(),
            aggregateId: 'seminar-1',
            aggregateState: ['seats' => 3],
            aggregateVersion: AggregateVersion::first()
        );

        /** @When reconstituting it from the snapshot */
        $seminar = Seminar::reconstitute(
            records: [],
            identity: new TicketId(value: 'seminar-1'),
            snapshot: $snapshot
        );

        /** @Then the state is restored */
        self::assertSame(3, $seminar->seats());
    }

    public function testDomainOperationWhenHandlerRecordsEventThenThrowsEventRecordedByHandler(): void
    {
        /** @Given a loyalty card whose handler records a bonus for a hundred points */
        $card = LoyaltyCard::blank(identity: new LoyaltyCardId(value: 'card-1'));

        /** @And a purchase that gives no bonus */
        $card->earn(points: 10);

        /** @Then an exception naming the event and the aggregate is thrown */
        $this->expectException(EventRecordedByHandler::class);
        $this->expectExceptionMessage(
            sprintf(
                'The handler of event <%s> records another event in aggregate <%s>.',
                PointsEarned::class,
                LoyaltyCard::class
            )
        );

        /** @When earning the points that give the bonus */
        $card->earn(points: 100);
    }

    public function testReconstituteCombinedWithSnapshotAndLaterEventsAdvancesAggregateVersion(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-8d');

        /** @And a blank cart */
        $cart = Cart::blank(identity: $cartId);

        /** @And a first product added */
        $cart->addProduct(productId: 'prod-1');

        /** @And a snapshot taken after the first product */
        $snapshot = Snapshot::fromAggregate(aggregate: $cart);

        /** @And a second product added after the snapshot */
        $cart->addProduct(productId: 'prod-2');

        /** @And the records after the snapshot filtered out */
        $laterRecords = $cart->peekEvents()->filter(
            predicates: static fn($record): bool => $record->aggregateVersion->isAfter(
                other: $snapshot->aggregateVersion()
            )
        );

        /** @When reconstituting from the snapshot and the later records */
        $reconstituted = Cart::reconstitute(records: $laterRecords, identity: $cartId, snapshot: $snapshot);

        /** @Then the aggregate version reflects the last applied event */
        self::assertSame(2, $reconstituted->aggregateVersion()->value);
    }

    public function testReconstituteWhenHandlersDependOnTheStateThenEachEventUsesTheCurrentOnes(): void
    {
        /** @Given a turnstile identity */
        $turnstileId = new TurnstileId(value: 'gate-1');

        /** @And a turnstile whose handlers change when it is unlocked */
        $original = Turnstile::blank(identity: $turnstileId);

        /** @And a push that it refuses while it is locked */
        $original->push();

        /** @And a coin that unlocks it */
        $original->insertCoin();

        /** @And a push that lets a person in */
        $original->push();

        /** @When reconstituting it from its records */
        $turnstile = Turnstile::reconstitute(records: $original->peekEvents(), identity: $turnstileId);

        /** @Then each push had the outcome that it had when it was recorded */
        self::assertSame(['refused', 'unlocked', 'entered'], $turnstile->history());
    }

    public function testReconstituteWhenBaseAndChildHavePrivateHandlersThenTheOneOfTheTraitUserRuns(): void
    {
        /** @Given a raffle identity */
        $raffleId = new TicketId(value: 'raffle-1');

        /** @And a raffle that declares the same private handler as the base class that uses the trait */
        $original = CharityRaffle::blank(identity: $raffleId);

        /** @And an entry */
        $original->enter();

        /** @When reconstituting it from its records */
        $raffle = CharityRaffle::reconstitute(records: $original->peekEvents(), identity: $raffleId);

        /** @Then the handler of the base class ran */
        self::assertSame(['base'], $raffle->entries());
    }

    public function testDomainOperationWhenEventCarriesOccurrenceInstantThenRecordCarriesThatInstant(): void
    {
        /** @Given a blank cart */
        $cart = Cart::blank(identity: new CartId(value: 'cart-occurred-at'));

        /** @And an occurrence instant read from a clock */
        $addedAt = Utc::fromIso8601(value: '2026-03-01T12:00:00+00:00');

        /** @When adding a product at that instant */
        $cart->addProduct(productId: 'prod-1', addedAt: $addedAt);

        /** @Then the recorded event carries the given instant */
        self::assertSame($addedAt, $cart->peekEvents()->first()->occurredAt);
    }

    public function testDomainOperationWhenReconstitutedWithRegisteredHandlersThenTakesTheNextVersion(): void
    {
        /** @Given a cart identity */
        $cartId = new CartId(value: 'cart-registered-next');

        /** @And a cart with registered handlers */
        $original = ExplicitCart::blank(identity: $cartId);

        /** @And one product */
        $original->addProduct(productId: 'prod-1');

        /** @And the cart reconstituted from its records */
        $cart = ExplicitCart::reconstitute(records: $original->peekEvents(), identity: $cartId);

        /** @When adding another product */
        $cart->addProduct(productId: 'prod-2');

        /** @Then its record has the following version */
        self::assertSame(2, $cart->peekEvents()->first()->aggregateVersion->value);
    }

    public function testReconstituteWhenSnapshotIsFromAnotherIdentityThenThrowsSnapshotIdentityMismatch(): void
    {
        /** @Given a snapshot of a cart */
        $snapshot = Snapshot::fromAggregate(aggregate: Cart::blank(identity: new CartId(value: 'cart-a')));

        /** @Then an exception indicating another identity is thrown */
        $this->expectException(SnapshotIdentityMismatch::class);
        $this->expectExceptionMessage(
            sprintf('The snapshot given to aggregate <%s> was taken from another identity.', Cart::class)
        );

        /** @When reconstituting another cart from it */
        Cart::reconstitute(records: [], identity: new CartId(value: 'cart-b'), snapshot: $snapshot);
    }

    public function testReconstituteWhenRecordIsFromAnotherIdentityThenThrowsEventStreamIdentityMismatch(): void
    {
        /** @Given the records of a cart */
        $records = Cart::withProducts(count: 1, cartId: new CartId(value: 'cart-a'))->peekEvents();

        /** @And the identity of another cart */
        $cartId = new CartId(value: 'cart-b');

        /** @And the stream of that cart, with a repeated version that belongs to the first one */
        $stream = Cart::withProducts(count: 1, cartId: $cartId)->peekEvents()->merge(other: $records);

        /** @Then an exception indicating another identity is thrown */
        $this->expectException(EventStreamIdentityMismatch::class);
        $this->expectExceptionMessage(
            sprintf('The event stream given to aggregate <%s> has a record of another identity.', Cart::class)
        );

        /** @When reconstituting the other cart from it */
        Cart::reconstitute(records: $stream, identity: $cartId);
    }

    public function testDomainOperationWhenAggregateHasMethodsNamedAsTheRecordingStepsThenRecordsTheEvent(): void
    {
        /** @Given a voucher with its own applyEvent, buildEventRecord, and appendRecordedEvent */
        $voucher = Voucher::blank(identity: new TicketId(value: 'voucher-1'));

        /** @When issuing it */
        $voucher->issue();

        /** @Then the event is applied */
        self::assertSame('issued', $voucher->status());

        /** @And it is recorded */
        self::assertSame(1, $voucher->peekEvents()->count());
    }

    public static function formsOfTheSameIdentity(): array
    {
        return [
            'another object'       => [new CartId(value: 'cart-1'), new CartId(value: 'cart-1')],
            'another class'        => [new CouponCode(value: 'cart-1'), new CartId(value: 'cart-1')],
            'UUID in uppercase'    => [
                new CartId(value: '0190B9A4-7A2C-7000-8000-00000000000A'),
                new CartId(value: '0190b9a4-7a2c-7000-8000-00000000000a')
            ],
            'UUID as value object' => [
                new WalletId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-00000000000a')),
                new CartId(value: '0190b9a4-7a2c-7000-8000-00000000000a')
            ]
        ];
    }
}
