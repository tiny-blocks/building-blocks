<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use InvalidArgumentException;

/**
 * Raised when the name of an event is not a PascalCase text of ASCII letters and digits.
 */
final class InvalidEventType extends InvalidArgumentException
{
    public function __construct(public readonly string $value, public readonly string $pattern)
    {
        $template = 'Event type <%s> does not match the required pattern <%s>.';

        parent::__construct(message: sprintf($template, addcslashes($value, "\0..\37\177..\377"), $pattern));
    }
}
