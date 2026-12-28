<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionProperty;

final class HiddenProperties
{
    /** @var array<class-string, array<class-string, HiddenProperties>> */
    private static array $known = [];

    /**
     * @param array<string, ReflectionProperty> $properties
     */
    private function __construct(public readonly array $properties)
    {
    }

    /**
     * @param class-string $class
     * @param class-string $viewer
     */
    public static function of(string $class, string $viewer): HiddenProperties
    {
        if (isset(self::$known[$class][$viewer])) {
            return self::$known[$class][$viewer];
        }

        $properties = [];
        $hierarchy = [$class, ...class_parents($class)];
        $hiddenFrom = Viewer::of(class: $viewer);

        foreach (array_diff($hierarchy, [$viewer]) as $name) {
            $properties += HierarchyClass::of(name: $name, viewer: $hiddenFrom, hierarchy: $hierarchy)->hiddenState();
        }

        return self::$known[$class][$viewer] = new HiddenProperties(properties: $properties);
    }

    /**
     * @return array<string, mixed>
     */
    public function valuesOf(object $target): array
    {
        $values = [];

        foreach ($this->properties as $key => $property) {
            if ($property->isInitialized($target)) {
                $values[$key] = $property->getValue($target);
            }
        }

        return $values;
    }
}
