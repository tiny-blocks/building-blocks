<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ArrayIterator;
use Ramsey\Uuid\Uuid as RamseyUuid;
use Ramsey\Uuid\UuidInterface;
use TinyBlocks\Mapper\Codec;
use TinyBlocks\Mapper\Mapper;

final readonly class PortableForm
{
    private const string FIELD_OF_A_FOREIGN_UUID = 'unwrapped';

    private function __construct(public mixed $value)
    {
    }

    public static function of(mixed $value): PortableForm
    {
        /** @var Mapper $mapper */
        static $mapper = Mapper::create()->withMapping(type: UuidInterface::class, mapping: Codec::from(
            decode: RamseyUuid::fromString(...),
            encode: static fn(UuidInterface $uuid): string => $uuid->toString()
        ));

        return new PortableForm(value: is_scalar($value)
            ? $value
            : array_first($mapper->toArray(source: new ArrayIterator([$value]))));
    }

    public function contradicts(PortableForm $other): bool
    {
        if (is_scalar($this->value) && is_scalar($other->value)) {
            return $this->value !== $other->value
                && IdentityText::of(value: $this->value)->differsFrom(other: IdentityText::of(value: $other->value));
        }

        $otherFields = match (true) {
            is_array($other->value)                                              => $other->value,
            array_key_exists(self::FIELD_OF_A_FOREIGN_UUID, (array)$this->value) => ['uuid' => $other->value],
            default                                                              => []
        };

        return is_array($this->value) && array_any(
            $this->value,
            static fn(mixed $field, int|string $name): bool => new PortableForm(value: $field)
                ->contradicts(other: new PortableForm(value: ($otherFields[$name] ?? null)))
        );
    }
}
