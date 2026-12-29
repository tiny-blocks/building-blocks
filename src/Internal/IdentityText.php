<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use TinyBlocks\Uuid\AnyUuid;

final readonly class IdentityText
{
    private const int UUID_BYTES = 16;

    private function __construct(private string $canonical)
    {
    }

    public static function of(bool|float|int|string $value): IdentityText
    {
        $written = (string)$value;
        $text = strlen($written) === self::UUID_BYTES ? bin2hex($written) : $written;

        return new IdentityText(canonical: (AnyUuid::tryFromString(value: $text)?->toString() ?? $written));
    }

    public function differsFrom(IdentityText $other): bool
    {
        return $this->canonical !== $other->canonical;
    }
}
