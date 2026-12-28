<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidUtc;
use TinyBlocks\BuildingBlocks\Utc;
use TinyBlocks\Mapper\Mapper;
use TinyBlocks\Time\Instant;

final class UtcTest extends TestCase
{
    public function testNowThenExposesMicrosecondPrecision(): void
    {
        /** @When the current moment is created and read back */
        $iso = Utc::now()->toIso8601();

        /** @Then it is exposed in UTC with six fractional digits */
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}\+00:00$/', $iso);
    }

    public function testEqualsWhenSamePointInTimeThenReturnsTrue(): void
    {
        /** @Given a moment in UTC */
        $utc = Utc::fromIso8601(value: '2026-02-17T10:30:00.123456+00:00');

        /** @And another moment at the same point in time, written with another offset */
        $other = Utc::fromIso8601(value: '2026-02-17T07:30:00.123456-03:00');

        /** @When comparing them */
        $areEqual = $utc->equals(other: $other);

        /** @Then they are equal */
        self::assertTrue($areEqual);
    }

    public function testEqualsWhenDifferentPointInTimeThenReturnsFalse(): void
    {
        /** @Given a moment in UTC */
        $utc = Utc::fromIso8601(value: '2026-02-17T10:30:00+00:00');

        /** @And another moment at a different point in time */
        $other = Utc::fromIso8601(value: '2020-01-01T00:00:00+00:00');

        /** @When comparing them */
        $areEqual = $utc->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testNowThenProducesUtcThatRoundTripsThroughIso8601(): void
    {
        /** @When the current moment is created */
        $utc = Utc::now();

        /** @Then it round-trips through its ISO 8601 representation */
        self::assertTrue($utc->equals(other: Utc::fromIso8601(value: $utc->toIso8601())));
    }

    public function testJsonSerializeWhenEncodedThenKeepsTheMicroseconds(): void
    {
        /** @Given a moment in UTC */
        $utc = Utc::fromIso8601(value: '2026-02-17T10:30:00.123456+00:00');

        /** @When encoding it as JSON */
        $json = json_encode($utc);

        /** @Then it is written as its ISO 8601 text, with the microseconds */
        self::assertSame('"2026-02-17T10:30:00.123456+00:00"', $json);
    }

    public function testFromInstantWhenInstantHasMicrosecondsThenKeepsThem(): void
    {
        /** @Given an instant with a sub-second part, written with another offset */
        $instant = Instant::fromString(value: '2026-02-17T07:30:00.106011-03:00');

        /** @When creating a moment from it */
        $utc = Utc::fromInstant(instant: $instant);

        /** @Then the moment keeps the microseconds */
        self::assertSame('2026-02-17T10:30:00.106011+00:00', $utc->toIso8601());
    }

    public function testFromIso8601WhenValueIsNotValidThenThrowsInvalidUtc(): void
    {
        /** @Then an exception indicating an invalid instant should be thrown */
        $this->expectException(InvalidUtc::class);
        $this->expectExceptionMessage('Value <not-a-valid-instant> is not a valid ISO 8601 instant.');

        /** @When creating a moment from a value that is not a valid date-time */
        Utc::fromIso8601(value: 'not-a-valid-instant');
    }

    #[DataProvider('unreadableTexts')]
    public function testReadByMapperWhenValueIsNotValidThenThrowsInvalidUtc(string $value): void
    {
        /** @Given a text that is not a moment */
        /** @Then an exception indicating an invalid instant should be thrown */
        $this->expectException(InvalidUtc::class);

        /** @When the mapper reads a moment from it */
        Mapper::create()->toObject(type: Utc::class, source: ['iso' => $value]);
    }

    #[DataProvider('unreadableTexts')]
    public function testFromIso8601WhenMomentDoesNotExistThenThrowsInvalidUtc(string $value): void
    {
        /** @Given a text that has no moment */
        /** @Then an exception indicating an invalid instant should be thrown */
        $this->expectException(InvalidUtc::class);

        /** @When creating a moment from it */
        Utc::fromIso8601(value: $value);
    }

    public function testFromIso8601WhenValueHasMicrosecondsThenKeepsThemInUtc(): void
    {
        /** @Given an ISO 8601 date-time string with microseconds and a non-UTC offset */
        $value = '2026-02-17T07:30:00.123456-03:00';

        /** @When a moment is created from it and read back */
        $iso = Utc::fromIso8601(value: $value)->toIso8601();

        /** @Then it is exposed in UTC with the microseconds kept */
        self::assertSame('2026-02-17T10:30:00.123456+00:00', $iso);
    }

    public function testFromIso8601WhenValueComesFromADatabaseThenReadsItAsUtc(): void
    {
        /** @Given a date and time as a database returns it, without an offset */
        $value = '2026-02-17 10:30:00.123456';

        /** @When a moment is created from it and read back */
        $iso = Utc::fromIso8601(value: $value)->toIso8601();

        /** @Then it is the same date and time in UTC */
        self::assertSame('2026-02-17T10:30:00.123456+00:00', $iso);
    }

    public function testReadByMapperWhenValueHasAnOffsetThenEqualsTheSameMoment(): void
    {
        /** @Given a source with a moment written with an offset */
        $source = ['iso' => '2026-02-17T07:30:00.123456-03:00'];

        /** @When the mapper reads a moment from it */
        $utc = Mapper::create()->toObject(type: Utc::class, source: $source);

        /** @Then it is equal to the same moment written in UTC */
        self::assertEquals(Utc::fromIso8601(value: '2026-02-17T10:30:00.123456+00:00'), $utc);
    }

    public function testToInstantWhenUtcHasMicrosecondsThenReturnsTheSameMoment(): void
    {
        /** @Given an instant with a sub-second part */
        $instant = Instant::fromString(value: '2026-02-17T10:30:00.106011+00:00');

        /** @When converting it to UTC and back */
        $converted = Utc::fromInstant(instant: $instant)->toInstant();

        /** @Then it denotes the same moment */
        self::assertTrue($instant->equals(other: $converted));
    }

    public function testEqualsWhenSameSecondButDifferentMicrosecondsThenReturnsFalse(): void
    {
        /** @Given a moment in UTC */
        $utc = Utc::fromIso8601(value: '2026-02-17T10:30:00.123456+00:00');

        /** @And another moment within the same second, one microsecond later */
        $other = Utc::fromIso8601(value: '2026-02-17T10:30:00.123457+00:00');

        /** @When comparing them */
        $areEqual = $utc->equals(other: $other);

        /** @Then they are not equal */
        self::assertFalse($areEqual);
    }

    public function testFromIso8601WhenValueHasUnprintableBytesThenMessageIsPrintable(): void
    {
        /** @Then an exception whose message escapes the unprintable bytes should be thrown */
        $this->expectException(InvalidUtc::class);
        $this->expectExceptionMessage('Value <a\\000\\033\\n\\177\\377b> is not a valid ISO 8601 instant.');

        /** @When creating a moment from a text with control characters and an invalid byte */
        Utc::fromIso8601(value: "a\0\e\n\x7F\xFFb");
    }

    public function testFromIso8601WhenValueHasNoFractionalSecondThenExposesZeroMicroseconds(): void
    {
        /** @Given an ISO 8601 date-time string without sub-second precision */
        $value = '2026-02-17T10:30:00+00:00';

        /** @When a moment is created from it and read back */
        $iso = Utc::fromIso8601(value: $value)->toIso8601();

        /** @Then it is exposed in UTC with microsecond precision */
        self::assertSame('2026-02-17T10:30:00.000000+00:00', $iso);
    }

    public static function unreadableTexts(): array
    {
        return [
            'garbage'             => ['garbage'],
            'NUL byte'            => ["2026-02-17T10:30:00+00:00\0"],
            'offset out of range' => ['2026-02-17T10:30:00+99:99'],
            'year out of range'   => ['9999-12-31T23:59:59.999999-14:00']
        ];
    }
}
