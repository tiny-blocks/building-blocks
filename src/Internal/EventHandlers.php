<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use Closure;
use TinyBlocks\BuildingBlocks\Event\EventRecord;
use TinyBlocks\BuildingBlocks\Exceptions\NoEventHandlerRegistered;

final readonly class EventHandlers
{
    private function __construct(
        private string $scope,
        private EventMethods $methods,
        private object $aggregate
    ) {
    }

    public static function of(string $scope, object $aggregate): EventHandlers
    {
        return new EventHandlers(
            scope: $scope,
            methods: EventMethods::of(class: $aggregate::class, scope: $scope),
            aggregate: $aggregate
        );
    }

    public function handle(EventRecord $record, array $handlers): void
    {
        if ($handlers === []) {
            $this->methods->methodFor(eventType: $record->eventType)->invoke($this->aggregate, $record->event);
            return;
        }

        $eventClass = $record->event::class;
        $handler = ($handlers[$eventClass] ?? throw new NoEventHandlerRegistered(
            eventClass: $eventClass,
            aggregateClass: $this->aggregate::class
        ));
        $apply = $handler instanceof Closure
            ? $handler
            : Closure::bind(static fn(callable $declared): Closure => $declared(...), null, $this->scope)($handler);
        $apply($record->event);
    }
}
