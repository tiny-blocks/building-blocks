<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionProperty;
use TinyBlocks\Mapper\Transient;

final readonly class HiddenProperty
{
    private const array BOOKKEEPING = ['recordedEvents', 'aggregateVersion'];

    private function __construct(public string $key, private object $target, private ReflectionProperty $property)
    {
    }

    /**
     * @param array<class-string> $hierarchy
     */
    public static function of(object $target, ReflectionProperty $property, array $hierarchy): HiddenProperty
    {
        $isRepeated = array_any(
            $hierarchy,
            static fn(string $class): bool => $class !== $property->class && property_exists($class, $property->name)
        );
        $template = '%s::%s';
        $key = $isRepeated ? sprintf($template, $property->class, $property->name) : $property->name;

        return new HiddenProperty(key: $key, target: $target, property: $property);
    }

    public function value(): mixed
    {
        return $this->property->getValue($this->target);
    }

    public function assign(mixed $value): void
    {
        $this->property->setValue($this->target, $value);
    }

    public function isState(): bool
    {
        $isBookkeeping = in_array($this->property->name, self::BOOKKEEPING, true)
            && $this->property->getAttributes(Transient::class) !== [];

        return !$this->property->isStatic() && !$this->property->isVirtual() && !$isBookkeeping;
    }

    public function isInitialized(): bool
    {
        return $this->property->isInitialized($this->target);
    }
}
