<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use Generator;
use ReflectionClass;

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
     * @return Generator<int, HiddenProperty>
     */
    public function hiddenStateOf(object $target): Generator
    {
        foreach (new ReflectionClass(objectOrClass: $this->name)->getProperties() as $property) {
            if (!$this->viewer->isBlindTo(property: $property)) {
                continue;
            }

            $hidden = HiddenProperty::of(target: $target, property: $property, hierarchy: $this->hierarchy);

            if ($hidden->isState()) {
                yield $hidden;
            }
        }
    }
}
