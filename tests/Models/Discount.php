<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRootBehavior;

final class Discount extends BaseDiscount implements EventualAggregateRoot
{
    use EventualAggregateRootBehavior;

    public static int $applications = 0;

    public string $kind { get => Discount::class; }

    public string $code { set { Discount::redeem(); } }

    protected static string $currency;

    private static int $redemptions = 0;

    private TicketId $id;

    public function __construct(int $used, int $limit, public int $percentage { set => min($value, $this->limit); })
    {
        parent::__construct(limit: $limit, used: $used);
    }

    public static function redeem(): void
    {
        self::$redemptions++;
    }

    public static function redemptions(): int
    {
        return self::$redemptions;
    }
}
