<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

abstract readonly class ReferenceCode
{
    public function __construct(private string $value)
    {
    }

    public function text(): string
    {
        return $this->value;
    }
}
