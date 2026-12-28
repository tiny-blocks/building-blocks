<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionProperty;
use TinyBlocks\BuildingBlocks\Entity\Identity;

final readonly class IdentityProperty
{
    private function __construct(private ReflectionProperty $property)
    {
    }

    /**
     * @param class-string $class
     * @param class-string $viewer
     */
    public static function named(string $name, string $class, string $viewer): IdentityProperty
    {
        return new IdentityProperty(property: new ReflectionProperty(
            class: property_exists($class, $name) ? $class : $viewer,
            property: $name
        ));
    }

    public function assign(object $entity, Identity $identity): void
    {
        $this->property->setValue($entity, $identity);
    }

    public function valueOf(object $entity): mixed
    {
        return $this->property->getValue($entity);
    }
}
