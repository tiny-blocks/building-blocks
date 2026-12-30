<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks;

use JsonSerializable;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidUtc;
use TinyBlocks\BuildingBlocks\Internal\JsonBehavior;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Time\Exceptions\InvalidInstant;
use TinyBlocks\Time\Instant;
use TinyBlocks\Time\Precision;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * A single point on the timeline in UTC, compared by the moment it represents.
 *
 * <p>Normalized to UTC with microsecond precision so that two values representing the same point in
 * time are equal regardless of how they were created, and so that the ISO 8601 representation
 * round-trips without losing the sub-second part.</p>
 */
#[Factory(method: 'fromIso8601')]
final readonly class Utc implements ValueObject, JsonSerializable
{
    use JsonBehavior;
    use ValueObjectBehavior;

    private function __construct(private string $iso)
    {
    }

    /**
     * Creates a UTC representing the current moment.
     *
     * @return Utc The current moment in UTC, with microsecond precision.
     */
    public static function now(): Utc
    {
        return Utc::fromInstant(instant: Instant::now());
    }

    /**
     * Creates a UTC from an Instant of <code>tiny-blocks/time</code>.
     *
     * <p>The microseconds are kept. Going through <code>Instant::toIso8601()</code> drops them, because its
     * default precision is the second.</p>
     *
     * @param Instant $instant The instant to convert.
     * @return Utc The same moment in UTC, with microsecond precision.
     */
    public static function fromInstant(Instant $instant): Utc
    {
        return new Utc(iso: $instant->toIso8601(precision: Precision::Microseconds));
    }

    /**
     * Creates a UTC from an ISO 8601 representation.
     *
     * <p>A date and time without an offset, separated by a space as databases return it, is read as UTC
     * (e.g. 2026-02-17 10:30:00 or 2026-02-17 10:30:00.123456).</p>
     *
     * @param string $value An ISO 8601 date-time string, with or without a fractional second
     *                      (e.g. 2026-02-17T10:30:00+00:00 or 2026-02-17T10:30:00.123456+00:00).
     * @return Utc The created moment in UTC, with microsecond precision.
     * @throws InvalidUtc If the value is not a valid ISO 8601 instant.
     */
    public static function fromIso8601(string $value): Utc
    {
        try {
            return Utc::fromInstant(instant: Instant::fromString(value: $value));
        } catch (InvalidInstant) {
            throw new InvalidUtc(value: $value);
        }
    }

    /**
     * Returns the Utc as JSON, the form <code>json_encode</code> and the mapper write.
     *
     * @return string The ISO 8601 text in UTC with microsecond precision, quotes included.
     */
    public function toJson(): string
    {
        $template = '"%s"';

        return sprintf($template, $this->iso);
    }

    /**
     * Returns the UTC as an Instant of <code>tiny-blocks/time</code>.
     *
     * @return Instant The same moment, with its microseconds.
     */
    public function toInstant(): Instant
    {
        return Instant::fromString(value: $this->iso);
    }

    /**
     * Returns the UTC as an ISO 8601 string with microsecond precision.
     *
     * @return string The ISO 8601 representation in UTC (e.g. 2026-02-17T10:30:00.123456+00:00).
     */
    public function toIso8601(): string
    {
        return $this->iso;
    }
}
