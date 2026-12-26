<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Event;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\OrderPlaced;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Event\EventRecords;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\BuildingBlocks\Uuid;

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
                id: Uuid::from(value: '0190b9a4-7a2c-7000-8000-000000000001'),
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
}
