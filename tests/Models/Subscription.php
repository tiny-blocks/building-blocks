<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

final class Subscription extends BaseSubscription
{
    public int $seats = 2;

    public string $currency = 'USD';

    private string $kind { get => Subscription::class; }

    public function kind(): string
    {
        return $this->kind;
    }
}
