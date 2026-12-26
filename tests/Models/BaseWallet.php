<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;

abstract class BaseWallet extends Ledger implements EventSourcingRoot
{
    use EventSourcingRootBehavior;

    protected WalletId $id;

    private string $label = 'shared';

    public function sharedLabel(): string
    {
        return $this->label;
    }
}
