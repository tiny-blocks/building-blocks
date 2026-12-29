<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use TinyBlocks\BuildingBlocks\Entity\Identity;

final readonly class StreamIdentity
{
    private function __construct(private mixed $value, private Identity $identity)
    {
    }

    public static function of(Identity $identity): StreamIdentity
    {
        return new StreamIdentity(value: $identity->identityValue(), identity: $identity);
    }

    public function differsFrom(Identity $other): bool
    {
        $value = $other->identityValue();

        return $value !== $this->value && (
            !$this->identity->equals($other)
            && PortableForm::of(value: $value)->contradicts(other: PortableForm::of(value: $this->value))
        );
    }
}
