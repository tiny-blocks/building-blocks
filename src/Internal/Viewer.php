<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionProperty;

final readonly class Viewer
{
    /**
     * @param class-string $class
     */
    private function __construct(private string $class)
    {
    }

    /**
     * @param class-string $class
     */
    public static function of(string $class): Viewer
    {
        return new Viewer(class: $class);
    }

    public function isBlindTo(ReflectionProperty $property): bool
    {
        if ($property->isPrivate()) {
            return true;
        }

        return property_exists($this->class, $property->name)
            && new ReflectionProperty(class: $this->class, property: $property->name)->isPrivate();
    }
}
