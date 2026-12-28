<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Internal;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\Reservation;
use TinyBlocks\BuildingBlocks\Internal\AggregateClass;

final class AggregateClassTest extends TestCase
{
    public function testNamedWhenInvokedTwiceThenKeepsTheLayoutOfTheClass(): void
    {
        /** @Given the name of an aggregate class */
        $name = Reservation::class;

        /** @When invoked twice */
        $first = AggregateClass::named(name: $name);
        $second = AggregateClass::named(name: $name);

        /** @Then the layout is worked out once */
        self::assertSame($first, $second);
    }
}
