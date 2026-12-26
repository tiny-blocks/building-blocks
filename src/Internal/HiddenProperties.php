<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use Generator;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int, HiddenProperty>
 */
final readonly class HiddenProperties implements IteratorAggregate
{
    private function __construct(private object $target, private Viewer $viewer)
    {
    }

    /**
     * @param class-string $viewer
     */
    public static function from(object $target, string $viewer): HiddenProperties
    {
        return new HiddenProperties(target: $target, viewer: Viewer::of(class: $viewer));
    }

    /**
     * @return Generator<string, mixed>
     */
    public function values(): Generator
    {
        foreach ($this as $property) {
            if ($property->isInitialized()) {
                yield $property->key => $property->value();
            }
        }
    }

    /**
     * @param array<string, mixed> $state
     */
    public function hydrate(array $state): void
    {
        foreach ($this as $property) {
            if (array_key_exists($property->key, $state)) {
                $property->assign(value: $state[$property->key]);
            }
        }
    }

    /**
     * @return Generator<int, HiddenProperty>
     */
    public function getIterator(): Generator
    {
        $hierarchy = [$this->target::class, ...class_parents($this->target)];

        foreach (array_diff($hierarchy, [$this->viewer->class]) as $class) {
            yield from HierarchyClass::of(name: $class, viewer: $this->viewer, hierarchy: $hierarchy)
                ->hiddenStateOf(target: $this->target);
        }
    }

    /**
     * @return Generator<int, string>
     */
    public function uninitializedKeys(): Generator
    {
        foreach ($this as $property) {
            if (!$property->isInitialized()) {
                yield $property->key;
            }
        }
    }
}
