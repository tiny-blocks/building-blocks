<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use RuntimeException;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Event\EventRecord;

/**
 * Raised when a stream has a record of an aggregate with another identity.
 */
final class EventStreamIdentityMismatch extends RuntimeException
{
    public function __construct(
        public readonly EventRecord $record,
        public readonly Identity $identity,
        public readonly string $aggregateClass
    ) {
        $template = 'The event stream given to aggregate <%s> has a record of another identity.';

        parent::__construct(message: sprintf($template, $aggregateClass));
    }
}
