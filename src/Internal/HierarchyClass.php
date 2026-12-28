<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionClass;
use ReflectionProperty;

final readonly class HierarchyClass
{
    /**
     * @param class-string $name
     * @param array<class-string> $hierarchy
     */
    private function __construct(private string $name, private Viewer $viewer, private array $hierarchy)
    {
    }

    /**
     * @param class-string $name
     * @param array<class-string> $hierarchy
     */
    public static function of(string $name, Viewer $viewer, array $hierarchy): HierarchyClass
    {
        return new HierarchyClass(name: $name, viewer: $viewer, hierarchy: $hierarchy);
    }

    /**
     * @return array<string, ReflectionProperty>
     */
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
