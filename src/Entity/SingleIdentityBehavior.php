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
            ? [...HiddenProperties::from(target: $this, viewer: self::class)->values()]
            : $visible;

        return reset($properties);
    }
}
