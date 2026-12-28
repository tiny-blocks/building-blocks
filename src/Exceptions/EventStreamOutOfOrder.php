<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use RuntimeException;
use TinyBlocks\BuildingBlocks\Aggregate\AggregateVersion;

/**
 * Raised when a record of a stream is repeated, out of order, or already included in the snapshot.
 */
final class EventStreamOutOfOrder extends RuntimeException
{
    public function __construct(
        public readonly AggregateVersion $current,
        public readonly AggregateVersion $received,
        public readonly string $aggregateClass
    ) {
        $template = 'Event stream of aggregate <%s> is out of order: version <%d> does not come after version <%d>.';

        parent::__construct(message: sprintf($template, $aggregateClass, $received->value, $current->value));
    }
}
