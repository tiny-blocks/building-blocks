<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use PropertyHookType;
use ReflectionClass;
use ReflectionProperty;

final class AggregateClass
{
    /** @var array<class-string, AggregateClass> */
    private static array $known = [];

    /**
     * @param array<string, ReflectionProperty> $hidden
     * @param array<string, ReflectionProperty> $declared
     * @param array<string, ReflectionProperty> $assignable
     */
    private function __construct(
        private readonly array $hidden,
        private readonly array $declared,
        private readonly array $assignable
    ) {
    }

    /**
     * @param class-string $name
     */
    public static function named(string $name): AggregateClass
    {
        if (isset(self::$known[$name])) {
            return self::$known[$name];
        }

        $declared = array_filter(
            array_column(new ReflectionClass(objectOrClass: $name)->getProperties(), null, 'name'),
            static fn(ReflectionProperty $property): bool => !$property->isStatic()
        );
        $assignable = array_filter(
            $declared,
            static fn(ReflectionProperty $property): bool => !$property->isVirtual()
                || $property->hasHook(PropertyHookType::Set)
        );

        return self::$known[$name] = new AggregateClass(
            hidden: HiddenProperties::of(class: $name, viewer: $name)->properties,
            declared: $declared,
            assignable: $assignable
        );
    }

    /**
     * @param array<string, mixed> $state
     */
    public function hydrate(array $state, object $target): void
    {
        foreach (array_intersect_key($state, $this->assignable) as $name => $value) {
            $this->assignable[$name]->setValue($target, $value);
        }

        foreach (array_intersect_key($this->hidden, $state) as $key => $property) {
            $property->setValue($target, $state[$key]);
        }
    }

    /**
     * @return list<string>
     */
    public function missingFrom(object $target): array
    {
        return array_keys(array_filter(
            [...$this->declared, ...$this->hidden],
            static fn(ReflectionProperty $property): bool => !$property->isInitialized($target)
        ));
    }
}
