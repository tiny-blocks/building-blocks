<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Internal;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\Cart;
use TinyBlocks\BuildingBlocks\Event\EventType;
use TinyBlocks\BuildingBlocks\Internal\EventMethods;

final class EventMethodsTest extends TestCase
{
    public function testMethodForWhenInvokedTwiceThenKeepsTheHandlerOfTheType(): void
    {
        /** @Given the name of an aggregate class */
        $class = Cart::class;

        /** @And the type of the event that it handles */
        $eventType = EventType::fromString(value: 'ProductAdded');

        /** @When invoked twice */
        $first = EventMethods::of(class: $class, scope: $class)->methodFor(eventType: $eventType);
        $second = EventMethods::of(class: $class, scope: $class)->methodFor(eventType: $eventType);

        /** @Then the handler is looked up once */
        self::assertSame($first, $second);
    }
}
