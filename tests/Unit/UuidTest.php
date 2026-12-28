<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid as RamseyUuid;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidUuid;
use TinyBlocks\BuildingBlocks\Uuid;
use TinyBlocks\Mapper\Mapper;

final class UuidTest extends TestCase
{
    private const string IDENTIFIER = '019e8ba3-5dd3-70c3-8f43-f3dd0224517d';
    private const string OTHER_IDENTIFIER = 'b10766b6-5f00-11f1-92d5-641c67863e22';
    private const string VERSION_4_IDENTIFIER = 'f47ac10b-58cc-4372-a567-0e02b2c3d479';

    public function testStringCastThenGivesTheCanonicalText(): void
    {
        /** @Given an identifier */
        $uuid = Uuid::from(value: self::IDENTIFIER);

        /** @When PHP converts it to text */
        $text = (string)$uuid;

        /** @Then it is the canonical text */
        self::assertSame(self::IDENTIFIER, $text);
    }

    public function testEqualsWhenSameIdentifierThenReturnsTrue(): void
    {
        /** @Given an identifier */
        $uuid = Uuid::from(value: self::IDENTIFIER);

        /** @And another identifier holding the same value */
        $other = Uuid::from(value: self::IDENTIFIER);

        /** @When comparing them */
        $areEqual = $uuid->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testGenerateV7ThenProducesVersion7Identifier(): void
    {
        /** @When a new identifier is generated */
        $uuid = Uuid::generateV7();

        /** @Then its version is 7 */
        self::assertSame(7, RamseyUuid::fromString(uuid: $uuid->toString())->getVersion());
    }

    public function testTryFromWhenValueIsNotValidThenReturnsNull(): void
    {
        /** @Given a text that is not a UUID */
        $value = 'not-a-valid-uuid';

        /** @When trying to create an identifier from it */
        $uuid = Uuid::tryFrom(value: $value);

        /** @Then there is no identifier */
        self::assertNull($uuid);
    }

    public function testFromThenExposesCanonicalStringRepresentation(): void
    {
        /** @Given a canonical UUID string */
        $value = self::IDENTIFIER;

        /** @When an identifier is created from it */
        $uuid = Uuid::from(value: $value);

        /** @Then it exposes the same canonical string representation */
        self::assertSame($value, $uuid->toString());
    }

    public function testFromWhenValueIsNotValidThenThrowsInvalidUuid(): void
    {
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);
        $this->expectExceptionMessage('Value <not-a-valid-uuid> is not a valid UUID.');

        /** @When creating an identifier from a value that is not a valid UUID */
        Uuid::from(value: 'not-a-valid-uuid');
    }

    public function testEqualsWhenDifferentIdentifierThenReturnsFalse(): void
    {
        /** @Given an identifier */
        $uuid = Uuid::from(value: self::IDENTIFIER);

        /** @And another identifier holding a different value */
        $other = Uuid::from(value: self::OTHER_IDENTIFIER);

        /** @When comparing them */
        $areEqual = $uuid->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testFromV7WhenValueIsNotValidThenThrowsInvalidUuid(): void
    {
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);
        $this->expectExceptionMessage('Value <not-a-valid-uuid> is not a valid UUID.');

        /** @When creating a version 7 identifier from a value that is not a valid UUID */
        Uuid::fromV7(value: 'not-a-valid-uuid');
    }

    #[DataProvider('textsOutOfVersion7')]
    public function testTryFromV7WhenValueIsNotVersion7ThenReturnsNull(string $value): void
    {
        /** @Given a text that is not a version 7 UUID */
        /** @When trying to create a version 7 identifier from it */
        $uuid = Uuid::tryFromV7(value: $value);

        /** @Then there is no identifier */
        self::assertNull($uuid);
    }

    public function testFromV7WhenVersionIsNotSevenThenThrowsInvalidUuid(): void
    {
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);
        $this->expectExceptionMessage('Value <f47ac10b-58cc-4372-a567-0e02b2c3d479> is not a valid UUID.');

        /** @When creating a version 7 identifier from a valid UUID whose version is not 7 */
        Uuid::fromV7(value: self::VERSION_4_IDENTIFIER);
    }

    public function testFromWhenValueIsUppercaseThenExposesCanonicalText(): void
    {
        /** @Given a UUID written in uppercase */
        $value = strtoupper(self::IDENTIFIER);

        /** @When an identifier is created from it */
        $uuid = Uuid::from(value: $value);

        /** @Then it exposes the canonical text */
        self::assertSame(self::IDENTIFIER, $uuid->toString());
    }

    public function testFromV7WhenValueIsUppercaseThenExposesCanonicalText(): void
    {
        /** @Given a version 7 UUID written in uppercase */
        $value = strtoupper(self::IDENTIFIER);

        /** @When a version 7 identifier is created from it */
        $uuid = Uuid::fromV7(value: $value);

        /** @Then it exposes the canonical text */
        self::assertSame(self::IDENTIFIER, $uuid->toString());
    }

    public function testJsonSerializeWhenEncodedThenWritesTheCanonicalText(): void
    {
        /** @Given an identifier */
        $uuid = Uuid::from(value: self::IDENTIFIER);

        /** @When encoding it as JSON */
        $json = json_encode($uuid);

        /** @Then it is written as its canonical text */
        self::assertSame(json_encode(self::IDENTIFIER), $json);
    }

    #[DataProvider('malformedTexts')]
    public function testFromWhenSeparatorsAreMisplacedThenThrowsInvalidUuid(string $value): void
    {
        /** @Given a text with the digits of a UUID and misplaced separators */
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);

        /** @When creating an identifier from it */
        Uuid::from(value: $value);
    }

    public function testTryFromWhenValueIsUppercaseThenExposesCanonicalText(): void
    {
        /** @Given a UUID written in uppercase */
        $value = strtoupper(self::OTHER_IDENTIFIER);

        /** @When trying to create an identifier from it */
        $uuid = Uuid::tryFrom(value: $value);

        /** @Then it exposes the canonical text */
        self::assertSame(self::OTHER_IDENTIFIER, $uuid?->toString());
    }

    #[DataProvider('writtenForms')]
    public function testFromWhenValueIsInAnotherFormThenExposesCanonicalText(string $value): void
    {
        /** @Given a UUID written in one of the accepted forms */
        /** @When an identifier is created from it */
        $uuid = Uuid::from(value: $value);

        /** @Then it exposes the canonical text */
        self::assertSame(self::IDENTIFIER, $uuid->toString());
    }

    #[DataProvider('unreadableSources')]
    public function testReadByMapperWhenValueIsNotValidThenThrowsInvalidUuid(array $source): void
    {
        /** @Given a source whose value is not a UUID */
        /** @Then an exception indicating an invalid UUID should be thrown */
        $this->expectException(InvalidUuid::class);

        /** @When the mapper reads an identifier from it */
        Mapper::create()->toObject(type: Uuid::class, source: $source);
    }

    public function testTryFromV7WhenValueIsVersion7ThenExposesCanonicalText(): void
    {
        /** @Given a version 7 UUID written in uppercase */
        $value = strtoupper(self::IDENTIFIER);

        /** @When trying to create a version 7 identifier from it */
        $uuid = Uuid::tryFromV7(value: $value);

        /** @Then it exposes the canonical text */
        self::assertSame(self::IDENTIFIER, $uuid?->toString());
    }

    public function testFromWhenValueHasUnprintableBytesThenMessageIsPrintable(): void
    {
        /** @Then an exception whose message escapes the unprintable bytes should be thrown */
        $this->expectException(InvalidUuid::class);
        $this->expectExceptionMessage('Value <a\\000\\033\\n\\177\\377b> is not a valid UUID.');

        /** @When creating an identifier from a text with control characters and an invalid byte */
        Uuid::from(value: "a\0\e\n\x7F\xFFb");
    }

    public function testReadByMapperWhenValueIsUppercaseThenEqualsTheSameIdentifier(): void
    {
        /** @Given a source with a UUID written in uppercase */
        $source = ['value' => strtoupper(self::IDENTIFIER)];

        /** @When the mapper reads an identifier from it */
        $uuid = Mapper::create()->toObject(type: Uuid::class, source: $source);

        /** @Then it is equal to the identifier of the lowercase text */
        self::assertEquals(Uuid::from(value: self::IDENTIFIER), $uuid);
    }

    public function testFromV7WhenValueIsVersion7ThenExposesCanonicalStringRepresentation(): void
    {
        /** @Given a canonical version 7 UUID string */
        $value = self::IDENTIFIER;

        /** @When a version 7 identifier is created from it */
        $uuid = Uuid::fromV7(value: $value);

        /** @Then it exposes the same canonical string representation */
        self::assertSame($value, $uuid->toString());
    }

    public function testFromWhenValueHasUnprintableBytesThenExceptionKeepsTheReceivedText(): void
    {
        /** @Given a text with a control character and an invalid byte */
        $value = "a\e\xFFb";

        try {
            /** @When creating an identifier from it */
            Uuid::from(value: $value);
            self::fail('InvalidUuid was expected.');
        } catch (InvalidUuid $exception) {
            /** @Then the exception carries the text as it was received */
            self::assertSame($value, $exception->value);
        }
    }

    public static function writtenForms(): array
    {
        return [
            'urn'             => ['urn:uuid:019e8ba3-5dd3-70c3-8f43-f3dd0224517d'],
            'braces'          => ['{019e8ba3-5dd3-70c3-8f43-f3dd0224517d}'],
            'without hyphens' => ['019e8ba35dd370c38f43f3dd0224517d']
        ];
    }

    public static function malformedTexts(): array
    {
        return [
            'empty group'    => ['0190b9a4-7a2c-7000-8000--000000000001'],
            'prefix within'  => ['0190b9a4-uuid:7a2c-7000-8000-000000000001'],
            'trailing break' => ["0190b9a4-7a2c-7000-8000-000000000001\n"]
        ];
    }

    public static function unreadableSources(): array
    {
        return [
            'number'  => [['value' => 12]],
            'empty'   => [['value' => '']],
            'garbage' => [['value' => 'garbage']]
        ];
    }

    public static function textsOutOfVersion7(): array
    {
        return [
            'nil'             => ['00000000-0000-0000-0000-000000000000'],
            'version 4'       => [self::VERSION_4_IDENTIFIER],
            'not a UUID'      => ['not-a-valid-uuid'],
            'another variant' => ['0190b9a4-7a2c-7000-c000-000000000001']
        ];
    }
}
