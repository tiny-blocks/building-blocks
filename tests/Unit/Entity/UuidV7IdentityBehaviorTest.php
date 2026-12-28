<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit\Entity;

use PHPUnit\Framework\TestCase;
use Test\TinyBlocks\BuildingBlocks\Models\CreditNoteId;
use Test\TinyBlocks\BuildingBlocks\Models\InvoiceId;
use Test\TinyBlocks\BuildingBlocks\Models\ReceiptId;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidUuid;
use TinyBlocks\BuildingBlocks\Uuid;
use TinyBlocks\Mapper\Mapper;

final class UuidV7IdentityBehaviorTest extends TestCase
{
    public function testEqualsWhenSameValueThenReturnsTrue(): void
    {
        /** @Given an identity */
        $invoiceId = InvoiceId::from(value: '0190b9a4-7a2c-7000-8000-00000000000a');

        /** @And another identity with the same value */
        $other = InvoiceId::from(value: '0190b9a4-7a2c-7000-8000-00000000000a');

        /** @When comparing them */
        $areEqual = $invoiceId->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenAnotherValueThenReturnsFalse(): void
    {
        /** @Given a generated identity */
        $invoiceId = InvoiceId::generate();

        /** @And another generated identity */
        $other = InvoiceId::generate();

        /** @When comparing them */
        $areEqual = $invoiceId->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testGenerateThenIdentityValueIsAVersion7Uuid(): void
    {
        /** @When an identity is generated */
        $invoiceId = InvoiceId::generate();

        /** @Then its value is the text of a version 7 UUID */
        self::assertSame($invoiceId->identityValue(), Uuid::fromV7(value: $invoiceId->identityValue())->toString());
    }

    public function testFromWhenVersionIsNotSevenThenThrowsInvalidUuid(): void
    {
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);
        $this->expectExceptionMessage('Value <f47ac10b-58cc-4372-a567-0e02b2c3d479> is not a valid UUID.');

        /** @When creating an identity from a version 4 UUID */
        InvoiceId::from(value: 'f47ac10b-58cc-4372-a567-0e02b2c3d479');
    }

    public function testEqualsWhenSameValueInAnotherClassThenReturnsFalse(): void
    {
        /** @Given the identity of an invoice */
        $invoiceId = InvoiceId::from(value: '0190b9a4-7a2c-7000-8000-00000000000a');

        /** @And the identity of a credit note with the same value */
        $creditNoteId = CreditNoteId::from(value: '0190b9a4-7a2c-7000-8000-00000000000a');

        /** @When comparing them */
        $areEqual = $invoiceId->equals(other: $creditNoteId);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testJsonEncodeWhenClassAlsoWritesJsonThenWritesTheText(): void
    {
        /** @Given an identity that also uses the behavior that writes JSON */
        $receiptId = ReceiptId::from(value: '0190b9a4-7a2c-7000-8000-00000000000a');

        /** @When encoding it as JSON */
        $json = json_encode($receiptId);

        /** @Then it is written as its text */
        self::assertSame('"0190b9a4-7a2c-7000-8000-00000000000a"', $json);
    }

    public function testReadByMapperWhenWrittenByItThenEqualsTheSameIdentity(): void
    {
        /** @Given an identity */
        $invoiceId = InvoiceId::from(value: '0190b9a4-7a2c-7000-8000-00000000000a');

        /** @And the form that the mapper writes for it */
        $written = Mapper::create()->toArray(source: $invoiceId);

        /** @When the mapper reads it back */
        $read = Mapper::create()->toObject(type: InvoiceId::class, source: $written);

        /** @Then it is the same identity */
        self::assertEquals($invoiceId, $read);
    }

    public function testFromWhenValueIsUppercaseThenIdentityValueIsTheCanonicalText(): void
    {
        /** @Given an identity created from a version 7 UUID in uppercase */
        $invoiceId = InvoiceId::from(value: '0190B9A4-7A2C-7000-8000-00000000000A');

        /** @When retrieving the identity value */
        $identityValue = $invoiceId->identityValue();

        /** @Then it is the canonical text */
        self::assertSame('0190b9a4-7a2c-7000-8000-00000000000a', $identityValue);
    }

    public function testReadByMapperWhenClassDeclaresItsFactoryThenRefusesOtherVersions(): void
    {
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);

        /** @When the mapper reads a version 4 UUID as an identity that declares its own factory */
        Mapper::create()->toObject(
            type: ReceiptId::class,
            source: ['value' => 'f47ac10b-58cc-4372-a567-0e02b2c3d479']
        );
    }
}
