<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Entity;

use TinyBlocks\BuildingBlocks\Internal\HiddenProperties;
use TinyBlocks\Vo\ValueObjectBehavior;

trait SingleIdentityBehavior
{
    use ValueObjectBehavior;

    public function identityValue(): mixed
    {
        $visible = get_object_vars($this);
        $properties = $visible === []
            ? HiddenProperties::of(class: static::class, viewer: self::class)->valuesOf(target: $this)
            : $visible;

        return array_first($properties);
    }
}
