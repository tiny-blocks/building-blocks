<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks;

use JsonSerializable;
use Ramsey\Uuid\Exception\InvalidArgumentException;
use Ramsey\Uuid\Uuid as RamseyUuid;
use Stringable;
use TinyBlocks\BuildingBlocks\Exceptions\InvalidUuid;
use TinyBlocks\Mapper\Factory;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

/**
 * A universally unique identifier, compared by its canonical value.
 */
#[Factory(method: 'from')]
final readonly class Uuid implements ValueObject, JsonSerializable, Stringable
{
    use ValueObjectBehavior;

    private const string VERSION_7 = '/\A.{14}7.{4}[89ab]/';

    private function __construct(private string $value)
    {
    }

    /**
     * Creates a Uuid from its string representation, in any version.
     *
     * <p>The canonical form is accepted in any letter case, and so are the 32 digits without hyphens, the form in
     * braces, and the URN. The identifier always holds the canonical form, in lowercase.</p>
     *
     * @param string $value The string representation of a UUID.
     * @return Uuid The created identifier.
     * @throws InvalidUuid If the value is not a valid UUID.
     */
    public static function from(string $value): Uuid
    {
        return (Uuid::tryFrom(value: $value) ?? throw new InvalidUuid(value: $value));
    }

    /**
     * Creates a Uuid from its version 7 string representation.
     *
     * @param string $value The string representation of a version 7 UUID, in a form {@see Uuid::from} accepts.
     * @return Uuid The created identifier.
     * @throws InvalidUuid If the value is not a valid UUID or its version is not 7.
     */
    public static function fromV7(string $value): Uuid
    {
        return (Uuid::tryFromV7(value: $value) ?? throw new InvalidUuid(value: $value));
    }

    /**
     * Creates a Uuid from its string representation, or returns null when the value is not a valid UUID.
     *
     * <p>Go on with the returned identifier and not with the received text, which may be in another of the forms
     * {@see Uuid::from} accepts.</p>
     *
     * @param string $value The candidate string representation of a UUID.
     * @return Uuid|null The created identifier, or null when the value is not a valid UUID.
     */
    public static function tryFrom(string $value): ?Uuid
    {
        try {
            return new Uuid(value: RamseyUuid::fromString(uuid: $value)->toString());
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Creates a Uuid from its version 7 string representation, or returns null when the value is not one.
     *
     * <p>Go on with the returned identifier and not with the received text, which may be in another of the forms
     * {@see Uuid::from} accepts.</p>
     *
     * @param string $value The candidate string representation of a version 7 UUID.
     * @return Uuid|null The created identifier, or null when the value is not a valid UUID or its version is not 7.
     */
    public static function tryFromV7(string $value): ?Uuid
    {
        $uuid = Uuid::tryFrom(value: $value);

        return !is_null($uuid) && preg_match(self::VERSION_7, $uuid->value) === 1 ? $uuid : null;
    }

    /**
     * Creates a Uuid generated as a version 7 (Unix Epoch time) identifier.
     *
     * @return Uuid The generated version 7 identifier.
     */
    public static function generateV7(): Uuid
    {
        return new Uuid(value: RamseyUuid::uuid7()->toString());
    }

    /**
     * Returns the Uuid as its canonical string representation.
     *
     * @return string The canonical string representation.
     */
    public function toString(): string
    {
        return $this->value;
    }

    /**
     * Returns the Uuid as its JSON representation, the form <code>tiny-blocks/mapper</code> writes.
     *
     * @return string The canonical string representation.
     */
    public function jsonSerialize(): string
    {
        return $this->value;
    }

    /**
     * Returns the Uuid as its canonical string representation, for the places where PHP converts an object to text.
     *
     * @return string The canonical string representation.
     */
    public function __toString(): string
    {
        return $this->value;
    }
}
