<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Event;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\Category;
use Test\TinyBlocks\BuildingBlocks\Models\CategoryMoved;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\OrderPlaced;
use Test\TinyBlocks\BuildingBlocks\Models\OrderShipped;
use Test\TinyBlocks\BuildingBlocks\Models\SeminarScheduled;
use Test\TinyBlocks\BuildingBlocks\Models\TicketId;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Period;
use TinyBlocks\Uuid\AnyUuid;
use TinyBlocks\Uuid\UuidV7;
use TinyBlocks\Uuid\Version;

final class EventRecordTest extends TestCase
{
    public function testEventRecordExposesEveryField(): void
    {
        /** @Given an event identifier */
        $id = UuidV7::generate();

        /** @And an aggregate identity */
        $orderId = new OrderId(value: 'ord-1');

        /** @And a domain event */
        $placedEvent = new OrderPlaced(item: 'book');

        /** @And the occurrence timestamp */
        $occurredAt = Utc::now();

        /** @And the first aggregate version */
        $aggregateVersion = AggregateVersion::first();

        /** @When building the EventRecord via the factory */
        $record = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion,
            id: $id,
            occurredAt: $occurredAt
        );

        /** @Then each public field is accessible with the expected value */
        self::assertSame($id, $record->id);
        self::assertSame($placedEvent, $record->event);
        self::assertSame($orderId, $record->aggregateId);
        self::assertSame(1, $record->revision->value);
        self::assertSame($occurredAt, $record->occurredAt);
        self::assertSame('Order', $record->aggregateType);
        self::assertSame('OrderPlaced', $record->eventType->value);
        self::assertSame($aggregateVersion, $record->aggregateVersion);
    }

    public function testFromFactoryUsesProvidedOptionalFields(): void
    {
        /** @Given an explicit identifier */
        $id = UuidV7::generate();

        /** @And an aggregate identity */
        $orderId = new OrderId(value: 'ord-of-2');

        /** @And a domain event */
        $placedEvent = new OrderPlaced(item: 'pen');

        /** @And an explicit occurrence timestamp */
        $occurredAt = Utc::now();

        /** @And the first aggregate version */
        $aggregateVersion = AggregateVersion::first();

        /** @When building the record via the factory with all optional fields */
        $record = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion,
            id: $id,
            occurredAt: $occurredAt
        );

        /** @Then the optional fields are applied exactly */
        self::assertSame($id, $record->id);
        self::assertSame($occurredAt, $record->occurredAt);
    }

    public function testFromFactoryBuildsRecordWithRequiredFields(): void
    {
        /** @Given an aggregate identity */
        $orderId = new OrderId(value: 'ord-of-1');

        /** @And a domain event */
        $placedEvent = new OrderPlaced(item: 'notebook');

        /** @And the first aggregate version */
        $aggregateVersion = AggregateVersion::first();

        /** @When building the record via the factory */
        $record = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion
        );

        /** @Then the envelope carries the expected metadata */
        self::assertSame('OrderPlaced', $record->eventType->value);
        self::assertSame(1, $record->revision->value);
        self::assertSame($placedEvent, $record->event);
        self::assertSame($orderId, $record->aggregateId);
        self::assertSame('Order', $record->aggregateType);
        self::assertSame($aggregateVersion, $record->aggregateVersion);
    }

    public function testEqualsReturnsTrueForRecordsBuiltFromEqualValues(): void
    {
        /** @Given an event identifier */
        $id = UuidV7::generate();

        /** @And an aggregate identity */
        $orderId = new OrderId(value: 'ord-1');

        /** @And a domain event */
        $placedEvent = new OrderPlaced(item: 'book');

        /** @And the occurrence timestamp */
        $occurredAt = Utc::now();

        /** @And the first aggregate version */
        $aggregateVersion = AggregateVersion::first();

        /** @And a first record built from those values */
        $first = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion,
            id: $id,
            occurredAt: $occurredAt
        );

        /** @And a second record built from the same values */
        $second = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion,
            id: $id,
            occurredAt: $occurredAt
        );

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testFromWhenIdIsOmittedThenGeneratesVersion7Identifier(): void
    {
        /** @Given an event */
        $event = new OrderPlaced(item: 'book');

        /** @When building a record without an identifier */
        $record = EventRecord::from(
            event: $event,
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the version of its identifier is 7 */
        self::assertSame(Version::V7, AnyUuid::fromString(value: $record->id->toString())->version());
    }

    public function testFromWhenNoInstantIsGivenThenStampsTheCurrentMoment(): void
    {
        /** @Given the moment before the record is built */
        $before = Utc::now()->toIso8601();

        /** @When building a record of an event that carries no instant */
        $record = EventRecord::from(
            event: new OrderPlaced(item: 'book'),
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the record is not stamped before that moment */
        self::assertGreaterThanOrEqual($before, $record->occurredAt->toIso8601());

        /** @And it is not stamped after the current one */
        self::assertLessThanOrEqual(Utc::now()->toIso8601(), $record->occurredAt->toIso8601());
    }

    public function testEqualsReturnsFalseForRecordsWithDifferentIdentifiers(): void
    {
        /** @Given an aggregate identity */
        $orderId = new OrderId(value: 'ord-1');

        /** @And a domain event */
        $placedEvent = new OrderPlaced(item: 'book');

        /** @And the occurrence timestamp */
        $occurredAt = Utc::now();

        /** @And the first aggregate version */
        $aggregateVersion = AggregateVersion::first();

        /** @And a first record with a unique identifier */
        $first = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion,
            id: UuidV7::generate(),
            occurredAt: $occurredAt
        );

        /** @And a second record with a different identifier */
        $second = EventRecord::from(
            event: $placedEvent,
            aggregateId: $orderId,
            aggregateType: 'Order',
            aggregateVersion: $aggregateVersion,
            id: UuidV7::generate(),
            occurredAt: $occurredAt
        );

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testFromWhenIdIsOmittedTwiceThenEachRecordHasItsOwnIdentifier(): void
    {
        /** @Given an event */
        $event = new OrderPlaced(item: 'book');

        /** @And a record built from it */
        $first = EventRecord::from(
            event: $event,
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @When building another record from the same values */
        $second = EventRecord::from(
            event: $event,
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the identifiers differ */
        self::assertNotSame($first->id->toString(), $second->id->toString());
    }

    public function testFromWhenEventCarriesOccurrenceInstantThenRecordUsesThatInstant(): void
    {
        /** @Given the instant the shipment happened */
        $shippedAt = Utc::fromIso8601(value: '2026-03-01T12:00:00+00:00');

        /** @And a domain event carrying that instant */
        $shippedEvent = new OrderShipped(carrier: 'UPS', shippedAt: $shippedAt);

        /** @When building the record via the factory without an explicit occurrence timestamp */
        $record = EventRecord::from(
            event: $shippedEvent,
            aggregateId: new OrderId(value: 'ord-of-3'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then the record carries the instant from the event */
        self::assertSame($shippedAt, $record->occurredAt);
    }

    public function testMappedRecordWhenEventLeadsBackToItselfThenThrowsUnmappableSource(): void
    {
        /** @Given a category */
        $category = new Category(name: 'books');

        /** @And that category moved under itself */
        $category->moveUnder(parent: $category);

        /** @And the record of an event that holds it */
        $record = EventRecord::from(
            event: new CategoryMoved(reason: 'typo', category: $category),
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Category',
            aggregateVersion: AggregateVersion::first()
        );

        /** @Then an exception indicating that the event cannot be written is raised */
        $this->expectException(UnmappableSource::class);

        /** @When the mapper writes the record */
        Mapper::create()->toArray(source: $record);
    }

    public function testFromWhenExplicitInstantAndEventInstantGivenThenExplicitInstantWins(): void
    {
        /** @Given the instant the event carries */
        $shippedAt = Utc::fromIso8601(value: '2026-03-01T12:00:00+00:00');

        /** @And a domain event carrying that instant */
        $shippedEvent = new OrderShipped(carrier: 'UPS', shippedAt: $shippedAt);

        /** @And an explicit occurrence timestamp that differs from the event instant */
        $occurredAt = Utc::fromIso8601(value: '2026-03-02T08:30:00+00:00');

        /** @When building the record via the factory with the explicit occurrence timestamp */
        $record = EventRecord::from(
            event: $shippedEvent,
            aggregateId: new OrderId(value: 'ord-of-4'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first(),
            occurredAt: $occurredAt
        );

        /** @Then the explicit occurrence timestamp is applied */
        self::assertSame($occurredAt, $record->occurredAt);
    }

    public function testMappedRecordWhenMicrosecondsArePreservedThenInstantAndPeriodKeepThem(): void
    {
        /** @Given the period of a seminar, with microseconds */
        $period = Period::from(
            from: Instant::fromString(value: '2026-02-17T10:30:00.123456+00:00'),
            to: Instant::fromString(value: '2026-02-17T11:30:00.654321+00:00')
        );

        /** @And an event that holds the period and the instant when it was announced */
        $scheduledEvent = new SeminarScheduled(
            period: $period,
            announcedAt: Instant::fromString(value: '2026-02-01T09:00:00.000007+00:00')
        );

        /** @And the record of that event */
        $record = EventRecord::from(
            event: $scheduledEvent,
            aggregateId: new TicketId(value: 'tic-1'),
            aggregateType: 'Seminar',
            aggregateVersion: AggregateVersion::first()
        );

        /** @When the mapper writes the record with microseconds */
        $written = Mapper::create()->toArray(
            source: $record,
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
            $written['event']
        );
    }
}
