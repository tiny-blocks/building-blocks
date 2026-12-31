<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionClass;

final readonly class HierarchyClass
{
    private function __construct(private string $name, private Viewer $viewer, private array $hierarchy)
    {
    }

    public static function of(string $name, Viewer $viewer, array $hierarchy): HierarchyClass
    {
        return new HierarchyClass(name: $name, viewer: $viewer, hierarchy: $hierarchy);
    }

    public function hiddenState(): array
    {
        $state = [];

        foreach (new ReflectionClass(objectOrClass: $this->name)->getProperties() as $property) {
            $hidden = HiddenProperty::of(property: $property, hierarchy: $this->hierarchy);

            if ($this->viewer->isBlindTo(property: $property) && $hidden->isState()) {
                $state[$hidden->key] = $property;
            }
        }

        return $state;
    }
}
