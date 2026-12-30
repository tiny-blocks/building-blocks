<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Upcast;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;
use TinyBlocks\BuildingBlocks\Event\EventType;
use TinyBlocks\BuildingBlocks\Event\Revision;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidRevision;
use TinyBlocks\BuildingBlocks\Upcast\IntermediateEvent;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Uuid\AnyUuid;

final class IntermediateEventTest extends TestCase
{
    public function testToJsonSerializesToJsonString(): void
    {
        /** @Given an intermediate event */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When converting to JSON */
        $json = $event->toJson();

        /** @Then the result is a valid JSON string with the expected structure */
        self::assertSame(
            '{"type":"ProductAdded","revision":1,"serializedEvent":{"productId":"prod-1"}}',
            $json
        );
    }

    public function testWithRevisionReturnsANewInstance(): void
    {
        /** @Given an intermediate event at revision 1 */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When bumping to revision 2 */
        $bumped = $event->withRevision(revision: Revision::of(value: 2));

        /** @Then the source event remains untouched */
        self::assertNotSame($event, $bumped);
        self::assertSame(1, $event->revision->value);
    }

    public function testIntermediateEventExposesEveryField(): void
    {
        /** @Given an event type */
        $eventType = EventType::fromString(value: 'ProductAdded');

        /** @And the initial revision */
        $revision = Revision::initial();

        /** @And a serialized event payload */
        $serializedEvent = ['productId' => 'prod-1'];

        /** @When building the intermediate event via the factory */
        $event = IntermediateEvent::from(type: $eventType, revision: $revision, serializedEvent: $serializedEvent);

        /** @Then each public field is accessible */
        self::assertSame($eventType, $event->type);
        self::assertSame($revision, $event->revision);
        self::assertSame($serializedEvent, $event->serializedEvent);
    }

    public function testWithRevisionOnlyReplacesTheRevision(): void
    {
        /** @Given an intermediate event at revision 1 */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When bumping to revision 2 */
        $bumped = $event->withRevision(revision: Revision::of(value: 2));

        /** @Then the revision changes */
        self::assertSame(2, $bumped->revision->value);
    }

    public function testEqualsReturnsFalseWhenOnlyTypeDiffers(): void
    {
        /** @Given two intermediate events sharing revision and payload */
        $revision = Revision::initial();

        /** @And differing only by type */
        $first = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: $revision,
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @And a counterpart with a different type */
        $second = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductRemoved'),
            revision: $revision,
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testEqualsReturnsFalseForDifferentPayloads(): void
    {
        /** @Given an event type */
        $eventType = EventType::fromString(value: 'ProductAdded');

        /** @And the initial revision */
        $revision = Revision::initial();

        /** @And a first event carrying payload a */
        $first = IntermediateEvent::from(type: $eventType, revision: $revision, serializedEvent: ['productId' => 'a']);

        /** @And a second event carrying payload b */
        $second = IntermediateEvent::from(type: $eventType, revision: $revision, serializedEvent: ['productId' => 'b']);

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testWithRevisionPreservesTheTypeAndPayload(): void
    {
        /** @Given an intermediate event at revision 1 */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When bumping to revision 2 */
        $bumped = $event->withRevision(revision: Revision::of(value: 2));

        /** @Then neither the type nor the payload are affected */
        self::assertSame('ProductAdded', $bumped->type->value);
        self::assertSame(['productId' => 'prod-1'], $bumped->serializedEvent);
    }

    public function testEqualsReturnsFalseWhenOnlyRevisionDiffers(): void
    {
        /** @Given two intermediate events sharing type and payload */
        $eventType = EventType::fromString(value: 'ProductAdded');

        /** @And differing only by revision */
        $first = IntermediateEvent::from(
            type: $eventType,
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @And a counterpart at a later revision */
        $second = IntermediateEvent::from(
            type: $eventType,
            revision: Revision::of(value: 2),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testToArraySerializesTypeAndRevisionToScalars(): void
    {
        /** @Given an intermediate event */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When converting to array */
        $array = $event->toArray();

        /** @Then type and revision are unwrapped to their scalar values */
        self::assertSame('ProductAdded', $array['type']);
        self::assertSame(1, $array['revision']);
        self::assertSame(['productId' => 'prod-1'], $array['serializedEvent']);
    }

    public function testWithSerializedEventOnlyReplacesThePayload(): void
    {
        /** @Given an intermediate event with an original payload */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When replacing the serialized payload */
        $updated = $event->withSerializedEvent(serializedEvent: ['productId' => 'prod-1', 'quantity' => 1]);

        /** @Then the payload changes */
        self::assertSame(['productId' => 'prod-1', 'quantity' => 1], $updated->serializedEvent);
    }

    public function testFromIterableWithTypedFieldsCreatesEqualEvent(): void
    {
        /** @Given an existing intermediate event */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When reconstituting from an iterable of typed values */
        $restored = IntermediateEvent::buildFrom(source: [
            'type'            => EventType::fromString(value: 'ProductAdded'),
            'revision'        => Revision::initial(),
            'serializedEvent' => ['productId' => 'prod-1']
        ]);

        /** @Then the restored event equals the original */
        self::assertTrue($restored->equals(other: $event));
    }

    public function testWithSerializedEventPreservesTheTypeAndRevision(): void
    {
        /** @Given an intermediate event with an original payload */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When replacing the serialized payload */
        $updated = $event->withSerializedEvent(serializedEvent: ['productId' => 'prod-1', 'quantity' => 1]);

        /** @Then neither the type nor the revision are affected */
        self::assertSame(1, $updated->revision->value);
        self::assertSame('ProductAdded', $updated->type->value);
    }

    public function testEqualsReturnsTrueForIdenticalIntermediateEvents(): void
    {
        /** @Given an event type */
        $eventType = EventType::fromString(value: 'ProductAdded');

        /** @And the initial revision */
        $revision = Revision::initial();

        /** @And a serialized event payload */
        $payload = ['productId' => 'prod-1'];

        /** @And a first intermediate event built from those values */
        $first = IntermediateEvent::from(type: $eventType, revision: $revision, serializedEvent: $payload);

        /** @And a second intermediate event built from the same values */
        $second = IntermediateEvent::from(type: $eventType, revision: $revision, serializedEvent: $payload);

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testEqualsReturnsFalseWhenOtherIsDifferentValueObjectType(): void
    {
        /** @Given an intermediate event */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @And a value object of a different class */
        $otherValueObject = AggregateVersion::first();

        /** @When comparing them */
        $areEqual = $event->equals(other: $otherValueObject);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenPayloadsHoldEqualValueObjectsThenReturnsTrue(): void
    {
        /** @Given an event whose payload holds an identifier */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001')]
        );

        /** @And another event whose payload holds the same identifier in another object */
        $other = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001')]
        );

        /** @When comparing them */
        $areEqual = $event->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testBuildFromWhenPayloadIsMissingThenThrowsUnmappableSource(): void
    {
        /** @Then an exception indicating a source that cannot be read should be thrown */
        $this->expectException(UnmappableSource::class);

        /** @When reading an event from a source without its payload */
        IntermediateEvent::buildFrom(source: ['type' => 'ProductAdded', 'revision' => 1]);
    }

    public function testBuildFromWhenRevisionIsNotValidThenThrowsInvalidRevision(): void
    {
        /** @Then an exception indicating an invalid revision should be thrown */
        $this->expectException(InvalidRevision::class);

        /** @When reading an event from a source with a revision below the lowest one */
        IntermediateEvent::buildFrom(source: ['type' => 'ProductAdded', 'revision' => 0, 'serializedEvent' => []]);
    }

    #[DataProvider('storedFormProvider')]
    public function testMatchesWhenTypeAndRevisionGivenThenBothMustBeTheOnesOfTheEvent(
        string $type,
        bool $expected,
        int $revision
    ): void {
        /** @Given an event stored as the second revision of its type */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::of(value: 2),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When asking whether it is stored under a type and a revision */
        $actual = $event->matches(type: $type, revision: $revision);

        /** @Then it is only when both are the same */
        self::assertSame($expected, $actual);
    }

    public static function storedFormProvider(): array
    {
        return [
            'Same type and revision' => ['type' => 'ProductAdded', 'revision' => 2, 'expected' => true],
            'Another type'           => ['type' => 'ProductRemoved', 'revision' => 2, 'expected' => false],
            'Earlier revision'       => ['type' => 'ProductAdded', 'revision' => 1, 'expected' => false],
            'Later revision'         => ['type' => 'ProductAdded', 'revision' => 3, 'expected' => false]
        ];
    }
}
