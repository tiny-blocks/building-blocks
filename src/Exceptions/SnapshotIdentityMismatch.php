<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Exceptions;

use RuntimeException;
use TinyBlocks\BuildingBlocks\Entity\Identity;
use TinyBlocks\BuildingBlocks\Snapshot\Snapshot;

/**
 * Raised when a snapshot was taken from an aggregate with another identity.
 */
final class SnapshotIdentityMismatch extends RuntimeException
{
    public function __construct(
        public readonly Identity $identity,
        public readonly Snapshot $snapshot,
        public readonly string $aggregateClass
    ) {
        $template = 'The snapshot given to aggregate <%s> was taken from another identity.';

        parent::__construct(message: sprintf($template, $aggregateClass));
    }
}
