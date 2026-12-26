<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final readonly class CouponCode extends TextIdentity
{
    public function __construct(private string $value)
    {
    }

    public function text(): string
    {
        return $this->value;
    }
}
