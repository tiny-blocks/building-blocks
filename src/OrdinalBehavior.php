<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks;

trait OrdinalBehavior
{
    abstract public function value(): int;

    /**
     * Tells whether this value comes after the given one, in the order of the type that both share.
     *
     * @param self $other The value of the same type to compare against.
     * @return bool True when this value is greater than the given one.
     */
    public function isAfter(Ordinal $other): bool
    {
        return $this->value() > $other->value();
    }

    /**
     * Tells whether this value comes before the given one, in the order of the type that both share.
     *
     * @param self $other The value of the same type to compare against.
     * @return bool True when this value is lower than the given one.
     */
    public function isBefore(Ordinal $other): bool
    {
        return $this->value() < $other->value();
    }
}
