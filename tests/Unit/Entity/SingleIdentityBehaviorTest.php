<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\CouponCode;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\ParcelId;
use Test\TinyBlocks\BuildingBlocks\Models\VoucherCode;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\Uuid\AnyUuid;

final class SingleIdentityBehaviorTest extends TestCase
{
    public function testIdentityValueReturnsTheSingleScalarField(): void
    {
        /** @Given a single-field identity */
        $orderId = new OrderId(value: 'ord-1');

        /** @When retrieving the identity value */
        $identityValue = $orderId->identityValue();

        /** @Then the scalar value is returned as-is */
        self::assertSame('ord-1', $identityValue);
    }

    public function testEqualsReturnsTrueForIdenticalSingleIdentities(): void
    {
        /** @Given two single identities with the same value */
        $first = new OrderId(value: 'ord-1');

        /** @And a matching counterpart */
        $second = new OrderId(value: 'ord-1');

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are considered equal */
        self::assertTrue($areEqual);
    }

    public function testEqualsReturnsFalseForDifferentSingleIdentities(): void
    {
        /** @Given two single identities with different values */
        $first = new OrderId(value: 'ord-1');

        /** @And a distinct counterpart */
        $second = new OrderId(value: 'ord-2');

        /** @When comparing them */
        $areEqual = $first->equals(other: $second);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testEqualsWhenFieldIsAValueObjectThenComparesItByValue(): void
    {
        /** @Given an identity that holds a UUID */
        $first = new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'));

        /** @And another one with a UUID of the same value */
        $second = new ParcelId(value: AnyUuid::fromString(value: '0190b9a4-7a2c-7000-8000-000000000001'));

        /** @When comparing them */
        $actual = $first->equals(other: $second);

        /** @Then they are equal */
        self::assertTrue($actual);
    }

    public function testEqualsWhenParentDeclaresPrivateFieldThenComparesIt(): void
    {
        /** @Given an identity whose private field is declared in a parent class */
        $voucherCode = new VoucherCode(value: 'V-1');

        /** @When comparing it with another value */
        $areEqual = $voucherCode->equals(other: new VoucherCode(value: 'V-2'));

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testIdentityValueWhenIdentityHasNoValueThenReturnsNull(): void
    {
        /** @Given an identity whose property was never assigned */
        $identity = new class implements SingleIdentity {
            use SingleIdentityBehavior;

            public string $value;
        };

        /** @When retrieving the identity value */
        $identityValue = $identity->identityValue();

        /** @Then it is null */
        self::assertNull($identityValue);
    }

    public function testIdentityValueWhenParentDeclaresPrivateFieldThenReturnsIt(): void
    {
        /** @Given an identity whose private field is declared in a parent class */
        $voucherCode = new VoucherCode(value: 'V-1');

        /** @When retrieving the identity value */
        $identityValue = $voucherCode->identityValue();

        /** @Then the private field is returned */
        self::assertSame('V-1', $identityValue);
    }

    public function testIdentityValueWhenSubclassDeclaresPrivateFieldThenReturnsIt(): void
    {
        /** @Given an identity whose private field is declared below the class that uses the trait */
        $couponCode = new CouponCode(value: 'SUMMER');

        /** @When retrieving the identity value */
        $identityValue = $couponCode->identityValue();

        /** @Then the private field is returned */
        self::assertSame('SUMMER', $identityValue);
    }
}
