<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionClass;
use ReflectionProperty;

final readonly class RawState
{
    /**
     * @param array<string, string> $hiddenNames
     * @param list<string> $visiblePrefixes
     */
    private function __construct(private array $hiddenNames, private array $visiblePrefixes)
    {
    }

    /**
     * @param class-string $class
     * @param class-string $viewer
     */
    public static function of(string $class, string $viewer): RawState
    {
        $template = "\0%s\0";

        return new RawState(
            hiddenNames: array_map(
                static fn(ReflectionProperty $property): string => $property->isPrivate()
                    ? $property->getMangledName()
                    : new ReflectionProperty(class: $class, property: $property->name)->getMangledName(),
                HiddenProperties::of(class: $class, viewer: $viewer)->properties
            ),
            visiblePrefixes: [sprintf($template, '*'), sprintf($template, $viewer)]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function valuesOf(object $target): array
    {
        $raw = get_mangled_object_vars(new ReflectionClass(objectOrClass: $target)->initializeLazyObject($target));
        $visible = array_diff_key($raw, array_flip($this->hiddenNames));
        $values = array_filter(
            array_combine(str_replace($this->visiblePrefixes, '', array_keys($visible)), $visible),
            static fn(string $name): bool => !str_contains($name, "\0"),
            ARRAY_FILTER_USE_KEY
        );

        foreach ($this->hiddenNames as $key => $mangledName) {
            if (array_key_exists($mangledName, $raw)) {
                $values[$key] = $raw[$mangledName];
            }
        }

        return $values;
    }
}
