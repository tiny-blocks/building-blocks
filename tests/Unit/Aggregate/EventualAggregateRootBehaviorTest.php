<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Aggregate;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Test\TinyBlocks\BuildingBlocks\Models\Ballot;
use Test\TinyBlocks\BuildingBlocks\Models\BaseMembership;
use Test\TinyBlocks\BuildingBlocks\Models\Discount;
use Test\TinyBlocks\BuildingBlocks\Models\GuestReservation;
use Test\TinyBlocks\BuildingBlocks\Models\Membership;
use Test\TinyBlocks\BuildingBlocks\Models\Order;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\OrderPlaced;
use Test\TinyBlocks\BuildingBlocks\Models\OrderShipped;
use Test\TinyBlocks\BuildingBlocks\Models\Reservation;
use Test\TinyBlocks\BuildingBlocks\Models\ReservationId;
use Test\TinyBlocks\BuildingBlocks\Models\TicketId;
use Test\TinyBlocks\BuildingBlocks\Models\TrialMembership;
use Test\TinyBlocks\BuildingBlocks\Models\VersionedMembershipId;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Exceptions\IncompleteAggregateState;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidEventType;
use TinyBlocks\BuildingBlocks\Utc;

final class EventualAggregateRootBehaviorTest extends TestCase
{
    public function testRecordedEventsCountMatchesEmittedEvents(): void
    {
        /** @Given a placed order */
        $order = Order::place(item: 'lamp', orderId: new OrderId(value: 'ord-3'));

        /** @And a shipping event emitted after placement */
        $order->ship(carrier: 'FedEx');

        /** @When retrieving recorded events */
        $records = $order->peekEvents();

        /** @Then the count matches the number of events */
        self::assertSame(2, $records->count());
    }

    public function testAggregateVersionIsOneAfterSinglePlacement(): void
    {
        /** @Given an order that emits a single event on creation */
        $order = Order::place(item: 'book', orderId: new OrderId(value: 'ord-1'));

        /** @When retrieving the aggregate version */
        $aggregateVersion = $order->aggregateVersion();

        /** @Then the aggregate version is 1 */
        self::assertSame(1, $aggregateVersion->value);
    }

    public function testFirstRecordedEventCarriesPlacementMetadata(): void
    {
        /** @Given an identity for the placed order */
        $orderId = new OrderId(value: 'ord-4');

        /** @And a placed order emitting an OrderPlaced event */
        $order = Order::place(item: 'chair', orderId: $orderId);

        /** @When inspecting the first recorded record */
        $record = $order->peekEvents()->first();

        /** @Then the envelope carries the placement metadata */
        self::assertSame('OrderPlaced', $record->eventType->value);
        self::assertSame(1, $record->revision->value);
        self::assertSame(1, $record->aggregateVersion->value);
        self::assertSame('Order', $record->aggregateType);
        self::assertInstanceOf(OrderPlaced::class, $record->event);
        self::assertSame($orderId, $record->aggregateId);
        self::assertSame('chair', $record->event->item);
    }

    public function testSecondRecordedEventCarriesShippingMetadata(): void
    {
        /** @Given a placed order */
        $order = Order::place(item: 'chair', orderId: new OrderId(value: 'ord-4b'));

        /** @And a shipping event emitted after placement */
        $order->ship(carrier: 'UPS');

        /** @When inspecting the last recorded record */
        $record = $order->peekEvents()->last();

        /** @Then the envelope carries the shipping metadata */
        self::assertSame('OrderShipped', $record->eventType->value);
        self::assertSame(2, $record->aggregateVersion->value);
        self::assertInstanceOf(OrderShipped::class, $record->event);
        self::assertSame('UPS', $record->event->carrier);
    }

    public function testOrderReconstituteRejectsForeignIdentityType(): void
    {
        /** @Given an identity belonging to a foreign aggregate type */
        $foreignIdentity = new ReservationId(value: 'res-1');

        /** @Then an exception indicating the wrong identity type should be thrown */
        $this->expectException(InvalidArgumentException::class);

        /** @When reconstituting an Order with a non-OrderId identity */
        Order::reconstitutePartial(
            identity: $foreignIdentity,
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 1)
        );
    }

    public function testReconstituteSilentlyIgnoresUnknownStateKeys(): void
    {
        /** @Given an identity for the aggregate */
        $reservationId = new ReservationId(value: 'res-1');

        /** @When reconstituting with a state map carrying a key absent from the aggregate */
        $reservation = Reservation::reconstitutePartial(
            identity: $reservationId,
            aggregateState: ['status' => 'pending', 'unknownProperty' => 'value'],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @Then no exception is raised, and the known identity is still restored */
        self::assertSame($reservationId, $reservation->identity());
    }

    public function testOrderReconstituteRestoresVersionForNextEvent(): void
    {
        /** @Given an Order reconstituted at version 9 */
        $order = Order::reconstitutePartial(
            identity: new OrderId(value: 'ord-rec-1'),
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 9)
        );

        /** @And a shipping event emitted on the reconstituted instance */
        $order->ship(carrier: 'DHL');

        /** @When inspecting the recorded event */
        $record = $order->peekEvents()->first();

        /** @Then the event carries version 10 */
        self::assertSame(10, $record->aggregateVersion->value);
    }

    public function testAggregateVersionAdvancesOnEverySubsequentEvent(): void
    {
        /** @Given a placed order */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-2'));

        /** @And a shipping event emitted after placement */
        $order->ship(carrier: 'DHL');

        /** @When retrieving the aggregate version */
        $aggregateVersion = $order->aggregateVersion();

        /** @Then the aggregate version reflects every emitted event */
        self::assertSame(2, $aggregateVersion->value);
    }

    public function testBufferAccumulatesAcrossOperationsWithoutClearing(): void
    {
        /** @Given a placed order whose events are still buffered */
        $order = Order::place(item: 'bottle', orderId: new OrderId(value: 'ord-7'));

        /** @And the buffer drained without clearing, simulating a save that reads but does not reset */
        $firstBatch = $order->peekEvents();

        /** @When a second operation emits a further event on the same instance */
        $order->ship(carrier: 'DHL');

        /** @Then the buffer accumulates events from both operations */
        self::assertSame(2, $order->peekEvents()->count());
        self::assertSame(1, $firstBatch->count());
    }

    public function testPeekEventsWhenCalledTwiceThenGivesTheSameRecords(): void
    {
        /** @Given an order with one recorded event */
        $order = Order::place(item: 'mug', orderId: new OrderId(value: 'ord-6'));

        /** @When peeking at its events twice */
        $first = $order->peekEvents();
        $second = $order->peekEvents();

        /** @Then both calls give the same records */
        self::assertSame($first->toArray(), $second->toArray());

        /** @And the buffer still has them all */
        self::assertSame($first->toArray(), $order->pullEvents()->toArray());
    }

    public function testReconstituteInitializesEmptyRecordedEventsBuffer(): void
    {
        /** @Given a reservation reconstituted via the trait default */
        $reservation = Reservation::reconstitutePartial(
            identity: new ReservationId(value: 'res-1'),
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @When retrieving the recorded events */
        $records = $reservation->peekEvents();

        /** @Then the buffer starts empty */
        self::assertTrue($records->isEmpty());
    }

    public function testReconstituteRestoresAggregateVersionForNextEvent(): void
    {
        /** @Given a reservation reconstituted at version 5 with pending status */
        $reservation = Reservation::reconstitutePartial(
            identity: new ReservationId(value: 'res-1'),
            aggregateState: ['status' => 'pending'],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @When confirming the reservation */
        $reservation->confirm();

        /** @Then the next recorded event carries version 6 */
        self::assertSame(6, $reservation->peekEvents()->first()->aggregateVersion->value);
    }

    public function testReconstituteRestoresIdentityWhenNoStateIsProvided(): void
    {
        /** @Given an identity to assign to the reconstituted aggregate */
        $reservationId = new ReservationId(value: 'res-1');

        /** @When reconstituting via the trait default with no state */
        $reservation = Reservation::reconstitutePartial(
            identity: $reservationId,
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @Then the identity is restored on the reconstituted aggregate */
        self::assertSame($reservationId, $reservation->identity());
    }

    public function testReconstituteHydratesStateSoCommandsBehaveCorrectly(): void
    {
        /** @Given a reservation reconstituted in confirmed status */
        $reservation = Reservation::reconstitutePartial(
            identity: new ReservationId(value: 'res-1'),
            aggregateState: ['status' => 'confirmed'],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @Then a RuntimeException is raised because state was correctly restored */
        $this->expectException(RuntimeException::class);

        /** @When attempting to confirm an already confirmed reservation */
        $reservation->confirm();
    }

    public function testReconstituteStrictWhenPropertyHasDefaultThenNotFlagged(): void
    {
        /** @Given an identity for an Order whose status property carries a default */
        $orderId = new OrderId(value: 'ord-strict-1');

        /** @When reconstituting the Order strictly with no state */
        $order = Order::reconstituteStrict(
            identity: $orderId,
            aggregateState: [],
            aggregateVersion: AggregateVersion::of(value: 1)
        );

        /** @Then the defaulted status does not trigger an incomplete-state failure */
        self::assertSame($orderId, $order->identity());
    }

    public function testPushEventWhenEventTypeIsInvalidThenVersionDoesNotAdvance(): void
    {
        /** @Given a membership */
        $membership = Membership::join(
            id: new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 1),
            note: 'first year',
            plan: 'gold'
        );

        try {
            /** @And a change whose event cannot be recorded */
            $membership->change(kind: 'not a type');
        } catch (InvalidEventType) {
            /** @When recording a valid change */
            $membership->change(kind: 'PlanChanged');
        }

        /** @Then it takes the first version */
        self::assertSame(1, $membership->peekEvents()->first()->aggregateVersion->value);

        /** @And the aggregate is at that version */
        self::assertSame(1, $membership->aggregateVersion()->value);
    }

    #[DataProvider('columnsWithNoStoredProperty')]
    public function testReconstitutePartialWhenKeyIsNoStoredPropertyThenIgnoresIt(string $columns): void
    {
        /** @Given a row whose last column is not a stored property */
        $row = array_combine(explode(',', $columns), [50, 10, 99]);

        /** @When reconstituting a discount from it */
        $discount = Discount::reconstitutePartial(
            identity: new TicketId(value: 'discount-1'),
            aggregateState: $row,
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the other columns are assigned */
        self::assertSame(10, $discount->percentage);
    }

    public function testReconstituteStrictWhenParentHasPrivateStateThenHydratesIt(): void
    {
        /** @Given the key of the note that the parent class also declares */
        $sharedNote = sprintf('%s::note', BaseMembership::class);

        /** @And a membership identity, private to the parent class */
        $membershipId = new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 1);

        /** @When reconstituting strictly with the state of both classes */
        $membership = Membership::reconstituteStrict(
            identity: $membershipId,
            aggregateState: ['plan' => 'gold', 'note' => 'own', $sharedNote => 'shared', 'aggregateVersion' => 9],
            aggregateVersion: AggregateVersion::of(value: 4)
        );

        /** @Then the private property of the parent class is hydrated */
        self::assertSame('gold', $membership->plan());

        /** @And the repeated name goes to the concrete class */
        self::assertSame('own', $membership->note());

        /** @And the qualified name goes to the parent class */
        self::assertSame('shared', $membership->sharedNote());

        /** @And the identity is restored */
        self::assertSame($membershipId, $membership->identity());

        /** @And the version comes from its own argument */
        self::assertSame(4, $membership->aggregateVersion()->value);
    }

    public function testReconstituteStrictWhenUnknownKeyProvidedThenStillSucceeds(): void
    {
        /** @Given an identity for an aggregate reconstituted with an unknown state key */
        $reservationId = new ReservationId(value: 'res-1');

        /** @When reconstituting strictly with all required state plus an unknown key */
        $reservation = Reservation::reconstituteStrict(
            identity: $reservationId,
            aggregateState: ['status' => 'pending', 'unknownProperty' => 'value'],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @Then the unknown key is ignored and reconstitution succeeds */
        self::assertSame($reservationId, $reservation->identity());
    }

    public function testReconstitutePartialWhenComputedPropertyHasSetHookThenRunsIt(): void
    {
        /** @Given the number of discounts already redeemed */
        $redemptions = Discount::redemptions();

        /** @When reconstituting a discount with a code, which has only a set hook */
        Discount::reconstitutePartial(
            identity: new TicketId(value: 'discount-1'),
            aggregateState: ['code' => 'SUMMER'],
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the hook ran once */
        self::assertSame(($redemptions + 1), Discount::redemptions());
    }

    public function testReconstituteStrictWhenParentStateIsMissingThenNamesItIncomplete(): void
    {
        /** @Given a membership identity */
        $membershipId = new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 1);

        try {
            /** @When reconstituting strictly without the state of the parent class */
            Membership::reconstituteStrict(
                identity: $membershipId,
                aggregateState: ['note' => 'own'],
                aggregateVersion: AggregateVersion::first()
            );
            self::fail('IncompleteAggregateState was expected.');
        } catch (IncompleteAggregateState $exception) {
            /** @Then the exception names the private properties of the parent class */
            self::assertSame([sprintf('%s::note', BaseMembership::class), 'plan'], $exception->propertyNames);
        }
    }

    public function testReconstituteStrictWhenStaticPropertyHasNoValueThenStillSucceeds(): void
    {
        /** @Given an identity for a discount whose class has a static property without a value */
        $discountId = new TicketId(value: 'discount-1');

        /** @When reconstituting it strictly with its whole state */
        $discount = Discount::reconstituteStrict(
            identity: $discountId,
            aggregateState: ['limit' => 50, 'percentage' => 10, 'used' => 3],
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the discount is returned with its identity */
        self::assertSame($discountId, $discount->identity());
    }

    public function testReconstituteStrictWhenRequiredPropertyOmittedThenNamesItIncomplete(): void
    {
        /** @Given an identity for an aggregate reconstituted without its required state */
        $reservationId = new ReservationId(value: 'res-1');

        try {
            /** @When reconstituting strictly with the required status omitted */
            Reservation::reconstituteStrict(
                identity: $reservationId,
                aggregateState: [],
                aggregateVersion: AggregateVersion::of(value: 5)
            );
        } catch (IncompleteAggregateState $exception) {
            /** @Then the exception names the uninitialized required property */
            self::assertSame(['status'], $exception->propertyNames);

            /** @And the message identifies that property */
            self::assertStringContainsString('status', $exception->getMessage());
        }
    }

    public function testReconstituteStrictWhenOverrideSkipsInheritedBufferThenStillSucceeds(): void
    {
        /** @Given a membership identity */
        $membershipId = new VersionedMembershipId(tenantId: 'acme', aggregateVersion: 1);

        /** @When reconstituting through an override that cannot reach the buffer of the parent class */
        $membership = TrialMembership::reconstituteStrict(
            identity: $membershipId,
            aggregateState: [],
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the aggregate is returned with no recorded events */
        self::assertTrue($membership->peekEvents()->isEmpty());
    }

    public function testPushEventWhenEventCarriesOccurrenceInstantThenRecordCarriesThatInstant(): void
    {
        /** @Given a placed order */
        $order = Order::place(item: 'desk', orderId: new OrderId(value: 'ord-6'));

        /** @And an occurrence instant read from a clock */
        $shippedAt = Utc::fromIso8601(value: '2026-03-01T12:00:00+00:00');

        /** @When shipping the order at that instant */
        $order->ship(carrier: 'UPS', shippedAt: $shippedAt);

        /** @Then the recorded shipping event carries the given instant */
        self::assertSame($shippedAt, $order->peekEvents()->last()->occurredAt);
    }

    public function testReconstituteStrictWhenAllRequiredStateProvidedThenMatchesLenientResult(): void
    {
        /** @Given a reservation reconstituted leniently with all required state */
        $lenient = Reservation::reconstitutePartial(
            identity: new ReservationId(value: 'res-1'),
            aggregateState: ['status' => 'pending'],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @When reconstituting the same reservation strictly */
        $strict = Reservation::reconstituteStrict(
            identity: new ReservationId(value: 'res-1'),
            aggregateState: ['status' => 'pending'],
            aggregateVersion: AggregateVersion::of(value: 5)
        );

        /** @Then the strict result equals the lenient result */
        self::assertEquals($lenient, $strict);
    }

    public function testReconstituteStrictWhenMultipleRequiredPropertiesMissingThenNamesThemAll(): void
    {
        /** @Given an identity for an aggregate carrying two required properties */
        $reservationId = new ReservationId(value: 'res-multi');

        try {
            /** @When reconstituting strictly with both required properties omitted */
            GuestReservation::reconstituteStrict(
                identity: $reservationId,
                aggregateState: [],
                aggregateVersion: AggregateVersion::of(value: 1)
            );
        } catch (IncompleteAggregateState $exception) {
            /** @Then the exception names every uninitialized required property */
            self::assertEqualsCanonicalizing(['status', 'guest'], $exception->propertyNames);
        }
    }

    public function testReconstitutePartialWhenKeysAreStaticPropertiesThenTheClassesAreNotChanged(): void
    {
        /** @Given a state with keys named after a static property of the class and one of its parent */
        $state = ['applications' => 99, 'instances' => 99];

        /** @When reconstituting a discount from it */
        Discount::reconstitutePartial(
            identity: new TicketId(value: 'discount-1'),
            aggregateState: $state,
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the static property of the class keeps its value */
        self::assertSame(0, Discount::$applications);

        /** @And the one of the parent class too */
        self::assertSame(0, Discount::instances());
    }

    public function testPushEventWhenAggregateHasMethodsNamedAsTheRecordingStepsThenRecordsTheEvent(): void
    {
        /** @Given a ballot with its own applyEvent, buildEventRecord, and appendRecordedEvent */
        $ballot = Ballot::reconstitutePartial(
            identity: new TicketId(value: 'ballot-1'),
            aggregateState: [],
            aggregateVersion: AggregateVersion::initial()
        );

        /** @When issuing it */
        $ballot->issue();

        /** @Then its event is recorded */
        self::assertSame(1, $ballot->peekEvents()->count());
    }

    public function testReconstitutePartialWhenPropertiesHaveSetHooksThenTheyRunInTheOrderOfTheKeys(): void
    {
        /** @Given a state whose limit comes before the percentage that it limits */
        $state = ['limit' => 50, 'percentage' => 80];

        /** @When reconstituting a discount from it */
        $discount = Discount::reconstitutePartial(
            identity: new TicketId(value: 'discount-1'),
            aggregateState: $state,
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the percentage is limited */
        self::assertSame(50, $discount->percentage);
    }

    public function testReconstitutePartialWhenParentHasPrivateSetHookThenItRunsAfterTheOwnProperties(): void
    {
        /** @Given a state whose first key is private to the parent class and limited by the second one */
        $state = ['used' => 80, 'limit' => 50];

        /** @When reconstituting a discount from it */
        $discount = Discount::reconstitutePartial(
            identity: new TicketId(value: 'discount-1'),
            aggregateState: $state,
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the use is limited */
        self::assertSame(50, $discount->used());
    }

    public static function columnsWithNoStoredProperty(): array
    {
        return [
            'number'            => ['limit,percentage,0'],
            'computed property' => ['limit,percentage,kind']
        ];
    }
}
