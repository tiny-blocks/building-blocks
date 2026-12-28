<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a text is not a UUID, or is not one of the version that is asked for.
 */
final class InvalidUuid extends InvalidArgumentException
{
    public function __construct(public readonly string $value)
    {
        $template = 'Value <%s> is not a valid UUID.';

        parent::__construct(message: sprintf($template, addcslashes($value, "\0..\37\177..\377")));
    }
}
