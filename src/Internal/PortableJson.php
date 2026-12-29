<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

trait PortableJson
{
    public function jsonSerialize(): mixed
    {
        return PortableForm::of(value: $this)->value;
    }
}
