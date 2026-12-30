<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Event;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\OrderPlaced;
use Test\TinyBlocks\BuildingBlocks\Models\ParcelId;
use Test\TinyBlocks\BuildingBlocks\Models\ParcelScanned;
use Test\TinyBlocks\BuildingBlocks\Models\ParcelWeighed;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Collection\KeyPreservation;
use TinyBlocks\Uuid\AnyUuid;

final class EventRecordsTest extends TestCase
{
    public function testFirstElementRoundTripsTheAddedRecord(): void
    {
        /** @Given a freshly built event record */
        $record = EventRecord::from(
            event: new OrderPlaced(item: 'book'),
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @And a collection carrying that record */
        $records = EventRecords::createFromEmpty()->add($record);

        /** @When retrieving the first element */
        $first = $records->first();

        /** @Then it matches the record added */
        self::assertSame($record, $first);
    }

    public function testCreateFromEmptyYieldsAnEmptyCollection(): void
    {
        /** @Given an empty EventRecords collection */
        $records = EventRecords::createFromEmpty();

        /** @When checking whether it is empty */
        $isEmpty = $records->isEmpty();

        /** @Then the collection is empty */
        self::assertTrue($isEmpty);
    }

    public function testToJsonWhenKeysAreDiscardedThenWritesAList(): void
    {
        /** @Given a collection carrying two records */
        $records = EventRecords::createFrom(elements: [
            EventRecord::from(
                event: new OrderPlaced(item: 'book'),
                aggregateId: new OrderId(value: 'ord-1'),
                aggregateType: 'Order',
                aggregateVersion: AggregateVersion::of(value: 1)
            ),
            EventRecord::from(
                event: new OrderPlaced(item: 'pen'),
                aggregateId: new OrderId(value: 'ord-1'),
                aggregateType: 'Order',
                aggregateVersion: AggregateVersion::of(value: 2)
            )
        ]);

        /** @And only the second record, still with its key */
        $latest = $records->slice(offset: 1);

        /** @When converting it to JSON without the keys */
        $json = $latest->toJson(keyPreservation: KeyPreservation::DISCARD);

        /** @Then it is a list */
        self::assertStringStartsWith('[{"id":', $json);

        /** @And with the keys it is an object */
        self::assertStringStartsWith('{"1":{"id":', $latest->toJson());
    }

    public function testAddingARecordYieldsACollectionOfOneElement(): void
    {
        /** @Given an empty EventRecords collection */
        $records = EventRecords::createFromEmpty();

        /** @And a freshly built event record */
        $record = EventRecord::from(
            event: new OrderPlaced(item: 'book'),
            aggregateId: new OrderId(value: 'ord-1'),
            aggregateType: 'Order',
            aggregateVersion: AggregateVersion::first()
        );

        /** @When adding the record */
        $updated = $records->add($record);

        /** @Then the count is one */
        self::assertSame(1, $updated->count());
    }

    public function testJsonSerializeWhenEncodedThenWritesEveryEnvelope(): void
    {
        /** @Given a collection carrying one record */
        $records = EventRecords::createFrom(elements: [
            EventRecord::from(
                event: new OrderPlaced(item: 'book'),
                aggregateId: new OrderId(value: 'ord-1'),
                aggregateType: 'Order',
                aggregateVersion: AggregateVersion::first(),
                id: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'),
                occurredAt: Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00')
            )
        ]);

        /** @When encoding it as JSON */
        $json = (string)json_encode($records);

        /** @Then every envelope is written with its fields */
        self::assertSame(
            [
                [
                    'id'               => '0190b9a4-7a2c-7000-8000-000000000001',
                    'event'            => 'book',
                    'revision'         => 1,
                    'eventType'        => 'OrderPlaced',
                    'occurredAt'       => '2026-02-17T10:30:00.000000+00:00',
                    'aggregateId'      => 'ord-1',
                    'aggregateType'    => 'Order',
                    'aggregateVersion' => 1
                ]
            ],
            json_decode($json, true)
        );
    }

    public function testJsonSerializeWhenSeveralRecordsThenWritesThemInOrder(): void
    {
        /** @Given a collection carrying two records */
        $records = EventRecords::createFrom(elements: [
            EventRecord::from(
                event: new OrderPlaced(item: 'book'),
                aggregateId: new OrderId(value: 'ord-1'),
                aggregateType: 'Order',
                aggregateVersion: AggregateVersion::of(value: 1)
            ),
            EventRecord::from(
                event: new OrderPlaced(item: 'pen'),
                aggregateId: new OrderId(value: 'ord-1'),
                aggregateType: 'Order',
                aggregateVersion: AggregateVersion::of(value: 2)
            )
        ]);

        /** @When giving its content to json_encode */
        $envelopes = $records->jsonSerialize();

        /** @Then there is one envelope for each record, in the same order */
        self::assertIsArray($envelopes);
        self::assertSame([1, 2], array_column($envelopes, 'aggregateVersion'));
    }

    public function testToJsonWhenEventHasAccentsAndAWholeFloatThenKeepsBoth(): void
    {
        /** @Given a collection with an event that has an accented text and a float without decimals */
        $records = EventRecords::createFrom(elements: [
            EventRecord::from(
                event: new ParcelWeighed(depot: 'São Paulo', kilograms: 2.0),
                aggregateId: new OrderId(value: 'ord-1'),
                aggregateType: 'Order',
                aggregateVersion: AggregateVersion::first()
            )
        ]);

        /** @When converting it to JSON */
        $json = $records->toJson();

        /** @Then the accents are not escaped, and the float is still a float */
        self::assertStringContainsString('"event":{"depot":"São Paulo","kilograms":2.0}', $json);
    }

    public function testJsonSerializeWhenEventHoldsAForeignUuidThenWritesItsText(): void
    {
        /** @Given a UUID of another library */
        $uuid = AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001');

        /** @And a collection with an event and an aggregate identity that hold it */
        $records = EventRecords::createFrom(elements: [
            EventRecord::from(
                event: new ParcelScanned(depot: 'north', parcel: $uuid),
                aggregateId: new ParcelId(value: $uuid),
                aggregateType: 'Parcel',
                aggregateVersion: AggregateVersion::first(),
                id: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000002'),
                occurredAt: Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00')
            )
        ]);

        /** @When encoding it as JSON */
        $json = (string)json_encode($records);

        /** @Then the event and the aggregate identity have the text of the UUID */
        self::assertSame(
            [
                [
                    'id'               => '0190b9a4-7a2c-7000-8000-000000000002',
                    'event'            => ['depot' => 'north', 'parcel' => '0190b9a4-7a2c-7000-8000-000000000001'],
                    'revision'         => 1,
                    'eventType'        => 'ParcelScanned',
                    'occurredAt'       => '2026-02-17T10:30:00.000000+00:00',
                    'aggregateId'      => ['value' => '0190b9a4-7a2c-7000-8000-000000000001'],
                    'aggregateType'    => 'Parcel',
                    'aggregateVersion' => 1
                ]
            ],
            json_decode($json, true)
        );

        /** @And toJson writes the same */
        self::assertSame($json, $records->toJson());
    }
}
