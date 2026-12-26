<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

abstract class Ledger
{
    private int $movements = 0;

    public function movements(): int
    {
        return $this->movements;
    }

    protected function countMovement(): void
    {
        $this->movements++;
    }
}
