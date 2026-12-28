<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Entity;

use Error;
use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\AppointmentId;
use Test\TinyBlocks\BuildingBlocks\Models\Cart;
use Test\TinyBlocks\BuildingBlocks\Models\CartId;
use Test\TinyBlocks\BuildingBlocks\Models\ConcertTicket;
use Test\TinyBlocks\BuildingBlocks\Models\Order;
use Test\TinyBlocks\BuildingBlocks\Models\OrderId;
use Test\TinyBlocks\BuildingBlocks\Models\OrderWithMissingIdentityProperty;
use Test\TinyBlocks\BuildingBlocks\Models\SeasonPass;
use Test\TinyBlocks\BuildingBlocks\Models\TicketId;
use TinyBlocks\BuildingBlocks\Entity\Entity;
use TinyBlocks\BuildingBlocks\Entity\EntityBehavior;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentity;
use TinyBlocks\BuildingBlocks\Entity\SingleIdentityBehavior;
use TinyBlocks\BuildingBlocks\Exceptions\MissingIdentityProperty;
use TinyBlocks\Vo\ValueObject;

final class EntityBehaviorTest extends TestCase
{
    public function testIdentityReturnsHeldIdentity(): void
    {
        /** @Given an order constructed with a known identity */
        $orderId = new OrderId(value: 'ord-1');

        /** @And the aggregate placed for that identity */
        $order = Order::place(item: 'book', orderId: $orderId);

        /** @When retrieving the identity */
        $identity = $order->identity();

        /** @Then the same identity instance is returned */
        self::assertSame($orderId, $identity);
    }

    public function testIdentityNameReturnsPropertyName(): void
    {
        /** @Given an order aggregate */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-1'));

        /** @When retrieving the identity property name */
        $name = $order->identityName();

        /** @Then it matches the value returned by identityProperty() */
        self::assertSame('id', $name);
    }

    public function testShipThrowsWhenIdentityPropertyIsMissing(): void
    {
        /** @Given an aggregate whose identityProperty() points to a non-existent property */
        $order = new OrderWithMissingIdentityProperty();

        /** @Then a MissingIdentityProperty exception carrying the property name is thrown */
        $this->expectException(MissingIdentityProperty::class);
        $this->expectExceptionMessage('nonExistentProperty');

        /** @When shipping the order and indirectly reaching identity resolution */
        $order->ship();
    }

    public function testIdentityEqualsReturnsTrueForEqualIdentity(): void
    {
        /** @Given an order and an identity with the same value */
        $order = Order::place(item: 'lamp', orderId: new OrderId(value: 'ord-5'));

        /** @And a separately constructed identity of equal value */
        $sameIdentity = new OrderId(value: 'ord-5');

        /** @When comparing the identity */
        $hasEqualIdentity = $order->identityEquals(other: $sameIdentity);

        /** @Then the comparison yields true */
        self::assertTrue($hasEqualIdentity);
    }

    public function testIdentityNameReturnsOverriddenPropertyName(): void
    {
        /** @Given a blank Cart with an explicit identityProperty override */
        $cart = Cart::blank(identity: new CartId(value: 'cart-identity'));

        /** @When retrieving the identity property name */
        $name = $cart->identityName();

        /** @Then it matches the overridden value */
        self::assertSame('cartId', $name);
    }

    public function testIdentityValueReturnsScalarForSingleIdentity(): void
    {
        /** @Given an order whose identity is a single-value identifier */
        $order = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-42'));

        /** @When retrieving the identity value */
        $identityValue = $order->identityValue();

        /** @Then the raw scalar is returned */
        self::assertSame('ord-42', $identityValue);
    }

    public function testIdentityEqualsReturnsFalseForDifferentIdentity(): void
    {
        /** @Given an order and an identity with a different value */
        $order = Order::place(item: 'lamp', orderId: new OrderId(value: 'ord-5'));

        /** @And a different identity value */
        $otherIdentity = new OrderId(value: 'ord-9');

        /** @When comparing the identity */
        $hasEqualIdentity = $order->identityEquals(other: $otherIdentity);

        /** @Then the comparison yields false */
        self::assertFalse($hasEqualIdentity);
    }

    public function testIdentityWhenNeverAssignedThenThrowsTheNativeError(): void
    {
        /** @Given a ticket created without an identity */
        $ticket = new ConcertTicket();

        /** @Then the native error about the initialization is thrown */
        $this->expectException(Error::class);
        $this->expectExceptionMessage('::$id must not be accessed before initialization');

        /** @When retrieving the identity */
        $ticket->identity();
    }

    public function testIdentityWhenPrivateToTheConcreteClassThenReturnsIt(): void
    {
        /** @Given a ticket identity */
        $ticketId = new TicketId(value: 'ticket-1');

        /** @And a ticket whose identity is private under an abstract base class */
        $ticket = ConcertTicket::blank(identity: $ticketId);

        /** @When retrieving the identity */
        $identity = $ticket->identity();

        /** @Then the same identity instance is returned */
        self::assertSame($ticketId, $identity);
    }

    public function testIdentityValueReturnsAssociativeArrayForCompoundIdentity(): void
    {
        /** @Given a compound identity */
        $appointmentId = new AppointmentId(tenantId: 'tenant-1', appointmentId: 'apt-1');

        /** @When retrieving the identity value */
        $identityValue = $appointmentId->identityValue();

        /** @Then an associative array with all fields is returned */
        self::assertSame(['tenantId' => 'tenant-1', 'appointmentId' => 'apt-1'], $identityValue);
    }

    public function testSameIdentityOfReturnsTrueForAggregatesWithEqualIdentity(): void
    {
        /** @Given two orders sharing the same identity value */
        $first = Order::place(item: 'book', orderId: new OrderId(value: 'ord-1'));

        /** @And a second order with the same identity value */
        $second = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-1'));

        /** @When comparing their identities */
        $haveSameIdentity = $first->sameIdentityOf(other: $second);

        /** @Then the comparison yields true */
        self::assertTrue($haveSameIdentity);
    }

    public function testIdentityEqualsWhenIdentityRenamesTheParameterThenComparesIt(): void
    {
        /** @Given an identity whose equals takes its argument under another name */
        $seat = new class implements SingleIdentity {
            use SingleIdentityBehavior;

            public int $number = 7;

            public function equals(ValueObject ...$seats): bool
            {
                return $seats === [$this];
            }
        };

        /** @And an entity with that identity */
        $entity = new readonly class ($seat) implements Entity {
            use EntityBehavior;

            public function __construct(private Identity $id)
            {
            }
        };

        /** @When comparing the identity */
        $hasEqualIdentity = $entity->identityEquals(other: $seat);

        /** @Then the comparison yields true */
        self::assertTrue($hasEqualIdentity);
    }

    public function testSameIdentityOfReturnsFalseForAggregatesWithDifferentIdentity(): void
    {
        /** @Given two orders with different identities */
        $first = Order::place(item: 'book', orderId: new OrderId(value: 'ord-1'));

        /** @And a second order with a different identity */
        $second = Order::place(item: 'pen', orderId: new OrderId(value: 'ord-2'));

        /** @When comparing their identities */
        $haveSameIdentity = $first->sameIdentityOf(other: $second);

        /** @Then the comparison yields false */
        self::assertFalse($haveSameIdentity);
    }

    public function testIdentityWhenParentAlsoDeclaresItThenReturnsTheOneOfTheClassThatUsesTheTrait(): void
    {
        /** @Given an identity for the class that uses the trait */
        $ticketId = new TicketId(value: 'ticket-1');

        /** @And a pass whose subclass has another private identity */
        $pass = new SeasonPass(id: new TicketId(value: 'season-1'), ticketId: $ticketId);

        /** @When retrieving the identity */
        $identity = $pass->identity();

        /** @Then it is the one of the class that uses the trait */
        self::assertSame($ticketId, $identity);
    }
}
