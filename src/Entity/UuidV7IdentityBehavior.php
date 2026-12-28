<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Entity;

use TinyBlocks\BuildingBlocks\Exceptions\InvalidUuid;
use TinyBlocks\BuildingBlocks\Uuid;

/**
 * Implements a {@see SingleIdentity} that wraps a version 7 {@see Uuid} and gives its text as the raw value.
 *
 * <p>The identity gets no JSON form here, and without one <code>json_encode</code> writes <code>{}</code>. Add
 * {@see JsonIdentityBehavior} to write its text.</p>
 *
 * <p><code>tiny-blocks/mapper</code> reads the identity through {@see Uuid::from}, which accepts every version. Declare
 * <code>#[Factory(method: 'from')]</code> on the class to have the version checked on that read too.</p>
 */
trait UuidV7IdentityBehavior
{
    use SingleIdentityBehavior;

    final private function __construct(private readonly Uuid $value)
    {
    }

    /**
     * Creates an identity from the text of a version 7 UUID.
     *
     * @param string $value The text of the UUID, in one of the forms {@see Uuid::from} accepts.
     * @return static The created identity.
     * @throws InvalidUuid If the value is not a valid UUID or its version is not 7.
     */
    public static function from(string $value): static
    {
        return new static(value: Uuid::fromV7(value: $value));
    }

    /**
     * Creates an identity with a new version 7 UUID.
     *
     * @return static The created identity.
     */
    public static function generate(): static
    {
        return new static(value: Uuid::generateV7());
    }

    public function identityValue(): string
    {
        return $this->value->toString();
    }
}
