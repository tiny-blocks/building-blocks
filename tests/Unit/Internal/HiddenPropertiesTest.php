<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Internal;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\BaseMembership;
use Test\TinyBlocks\BuildingBlocks\Models\Membership;
use TinyBlocks\BuildingBlocks\Internal\HiddenProperties;

final class HiddenPropertiesTest extends TestCase
{
    public function testOfWhenInvokedTwiceThenKeepsTheLayoutOfTheHierarchy(): void
    {
        /** @Given the name of a class whose parent has private properties */
        $class = Membership::class;

        /** @When invoked twice for the same viewer */
        $first = HiddenProperties::of(class: $class, viewer: BaseMembership::class);
        $second = HiddenProperties::of(class: $class, viewer: BaseMembership::class);

        /** @Then the layout is worked out once */
        self::assertSame($first, $second);
    }
}
