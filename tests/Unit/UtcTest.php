<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Unit;

use PHPUnit\Framework\TestCase;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidUtc;
use TinyBlocks\BuildingBlocks\Utc;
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

    public function testFromIso8601WhenValueHasMicrosecondsThenKeepsThemInUtc(): void
    {
        /** @Given an ISO 8601 date-time string with microseconds and a non-UTC offset */
        $value = '2026-02-17T07:30:00.123456-03:00';

        /** @When a moment is created from it and read back */
        $iso = Utc::fromIso8601(value: $value)->toIso8601();

        /** @Then it is exposed in UTC with the microseconds kept */
        self::assertSame('2026-02-17T10:30:00.123456+00:00', $iso);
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

    public function testFromIso8601WhenValueHasNoFractionalSecondThenExposesZeroMicroseconds(): void
    {
        /** @Given an ISO 8601 date-time string without sub-second precision */
        $value = '2026-02-17T10:30:00+00:00';

        /** @When a moment is created from it and read back */
        $iso = Utc::fromIso8601(value: $value)->toIso8601();

        /** @Then it is exposed in UTC with microsecond precision */
        self::assertSame('2026-02-17T10:30:00.000000+00:00', $iso);
    }
}
