<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final readonly class ForeignUuid
{
    public function __construct(public string $uuid, public ?ForeignUuid $unwrapped = null)
    {
    }
}
