<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use LogicException;

/**
 * Raised when an event is recorded and its handler records another one.
 */
final class EventRecordedByHandler extends LogicException
{
    public function __construct(public readonly string $eventClass, public readonly string $aggregateClass)
    {
        $template = 'The handler of event <%s> records another event in aggregate <%s>.';

        parent::__construct(message: sprintf($template, $eventClass, $aggregateClass));
    }
}
