<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

abstract class BaseDiscount
{
    private static int $instances = 0;

    public function __construct(protected int $limit, private int $used { set => min($value, $this->limit); })
    {
        self::$instances++;
    }

    public static function instances(): int
    {
        return self::$instances;
    }

    public function used(): int
    {
        return $this->used;
    }
}
