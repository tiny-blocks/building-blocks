<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Upcast;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\ProductV1Upcaster;
use TinyBlocks\BuildingBlocks\Event\EventType;
use TinyBlocks\BuildingBlocks\Event\Revision;
use TinyBlocks\BuildingBlocks\Upcast\IntermediateEvent;
use TinyBlocks\BuildingBlocks\Upcast\SingleUpcasterBehavior;
use TinyBlocks\BuildingBlocks\Upcast\Upcaster;

final class SingleUpcasterBehaviorTest extends TestCase
{
    public function testUpcastBumpsTheRevisionOfAMatchingEvent(): void
    {
        /** @Given a ProductAdded event at revision 1 */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When upcasting with ProductV1Upcaster */
        $upcasted = new ProductV1Upcaster()->upcast(event: $event);

        /** @Then the revision is bumped to the target value */
        self::assertSame(2, $upcasted->revision->value);
    }

    public function testUpcastEnrichesThePayloadOfAMatchingEvent(): void
    {
        /** @Given a ProductAdded event at revision 1 */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When upcasting with ProductV1Upcaster */
        $upcasted = new ProductV1Upcaster()->upcast(event: $event);

        /** @Then the payload is enriched with the default quantity */
        self::assertSame(['productId' => 'prod-1', 'quantity' => 1], $upcasted->serializedEvent);
    }

    public function testUpcastReturnsUnchangedEventForMismatchedType(): void
    {
        /** @Given an event whose type is not the one the upcaster handles */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'OrderPlaced'),
            revision: Revision::initial(),
            serializedEvent: ['item' => 'book']
        );

        /** @When applying the upcaster */
        $upcasted = new ProductV1Upcaster()->upcast(event: $event);

        /** @Then the same instance is returned unchanged */
        self::assertSame($event, $upcasted);
    }

    public function testUpcastReturnsUnchangedEventForMismatchedRevision(): void
    {
        /** @Given a ProductAdded event at revision 2, past the upcaster's FROM_REVISION */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::of(value: 2),
            serializedEvent: ['productId' => 'prod-1', 'quantity' => 1]
        );

        /** @When applying the upcaster */
        $upcasted = new ProductV1Upcaster()->upcast(event: $event);

        /** @Then the same instance is returned unchanged */
        self::assertSame($event, $upcasted);
    }

    public function testUpcastWhenRewriteRenamesTheParameterThenAppliesIt(): void
    {
        /** @Given an upcaster whose rewrite names its parameter in another way */
        $upcaster = new class implements Upcaster {
            use SingleUpcasterBehavior;

            private const int TO_REVISION = 2;
            private const int FROM_REVISION = 1;
            private const string EXPECTED_EVENT_TYPE = 'ProductAdded';

            protected function rewrite(array $stored): array
            {
                return [...$stored, 'quantity' => 1];
            }
        };

        /** @And an event at revision 1 */
        $event = IntermediateEvent::from(
            type: EventType::fromString(value: 'ProductAdded'),
            revision: Revision::initial(),
            serializedEvent: ['productId' => 'prod-1']
        );

        /** @When upcasting the event */
        $upcasted = $upcaster->upcast(event: $event);

        /** @Then the payload is rewritten */
        self::assertSame(['productId' => 'prod-1', 'quantity' => 1], $upcasted->serializedEvent);
    }
}
