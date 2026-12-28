<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a text is not a moment in the ISO 8601 format.
 */
final class InvalidUtc extends InvalidArgumentException
{
    public function __construct(public readonly string $value)
    {
        $template = 'Value <%s> is not a valid ISO 8601 instant.';

        parent::__construct(message: sprintf($template, addcslashes($value, "\0..\37\177..\377")));
    }
}
