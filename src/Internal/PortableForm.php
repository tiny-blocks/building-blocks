<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use TinyBlocks\Collection\Collection;

final readonly class PortableForm
{
    private function __construct(public mixed $value)
    {
    }

    public static function of(mixed $value): PortableForm
    {
        return new PortableForm(value: is_scalar($value)
            ? $value
            : array_first(Collection::createFrom(elements: [$value])->toArray()));
    }

    public function contradicts(PortableForm $other): bool
    {
        if (is_scalar($this->value) && is_scalar($other->value)) {
            return (string)$this->value !== (string)$other->value;
        }

        $otherFields = is_array($other->value) ? $other->value : [];

        return is_array($this->value) && array_any(
            $this->value,
            static fn(mixed $field, int|string $name): bool => new PortableForm(value: $field)
                ->contradicts(other: new PortableForm(value: ($otherFields[$name] ?? null)))
        );
    }
}
