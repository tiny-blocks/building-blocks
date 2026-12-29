<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

trait JsonBehavior
{
    public function jsonSerialize(): mixed
    {
        return json_decode($this->toJson());
    }
}
