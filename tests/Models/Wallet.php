<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use DomainException;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

final class Wallet extends BaseWallet
{
    private static int $limit = 1000;

    private int $balance = 0;

    private string $label = 'personal';

    private string $nickname;

    private int $versionInHandler = 0;

    public function label(): string
    {
        return $this->label;
    }

    public function rename(string $nickname): void
    {
        $this->nickname = $nickname;
    }

    public function balance(): int
    {
        return $this->balance;
    }

    public function deposit(int $amount): void
    {
        $this->when(event: new MoneyDeposited(amount: $amount));
    }

    public function nickname(): string
    {
        return $this->nickname;
    }

    public function applySnapshot(Snapshot $snapshot): void
    {
        $this->balance = $snapshot->aggregateState()['balance'];
    }

    public function versionInHandler(): int
    {
        return $this->versionInHandler;
    }

    protected function whenMoneyDeposited(MoneyDeposited $event): void
    {
        if ($event->amount > self::$limit) {
            $template = 'Deposit of <%d> exceeds the limit of <%d>.';

            throw new DomainException(message: sprintf($template, $event->amount, self::$limit));
        }

        $this->countMovement();
        $this->balance += $event->amount;
        $this->versionInHandler = $this->aggregateVersion()->value;
    }
}
