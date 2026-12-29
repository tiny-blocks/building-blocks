<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Entity;

use Random\RandomException;
use TinyBlocks\Uuid\Exceptions\InvalidUuid;
use TinyBlocks\Uuid\UuidV7;

/**
 * Implements a {@see SingleIdentity} that wraps a {@see UuidV7} and gives its text as the raw value.
 *
 * <p>The identity gets no JSON form here, and without one <code>json_encode</code> writes <code>{}</code>. Add
 * {@see JsonIdentityBehavior} to write its text.</p>
 */
trait UuidV7IdentityBehavior
{
    use SingleIdentityBehavior;

    final private function __construct(private readonly UuidV7 $value)
    {
    }

    /**
     * Creates an identity from the text of a version 7 UUID.
     *
     * @param string $value The text of the UUID, in one of the forms {@see UuidV7::fromString} accepts.
     * @return static The created identity.
     * @throws InvalidUuid If the value is not a valid UUID or its version is not 7.
     */
    public static function from(string $value): static
    {
        return new static(value: UuidV7::fromString(value: $value));
    }

    /**
     * Creates an identity with a new version 7 UUID.
     *
     * @return static The created identity.
     * @throws RandomException If the system has no source of random bytes.
     */
    public static function generate(): static
    {
        return new static(value: UuidV7::generate());
    }

    public function identityValue(): string
    {
        return $this->value->toString();
    }
}
