<?php

declare(strict_types=1);

namespace TinyBlocks\BuildingBlocks\Internal;

use ReflectionClass;
use ReflectionMethod;
use TinyBlocks\BuildingBlocks\Event\EventType;
use TinyBlocks\BuildingBlocks\Exceptions\EventHandlerMethodNotFound;

final class EventMethods
{
    private static array $known = [];

    private array $methods = [];

    private function __construct(private readonly string $class, private readonly string $scope)
    {
    }

    public static function of(string $class, string $scope): EventMethods
    {
        return self::$known[$class][$scope] ??= new EventMethods(class: $class, scope: $scope);
    }

    public function methodFor(EventType $eventType): ReflectionMethod
    {
        if (isset($this->methods[$eventType->value])) {
            return $this->methods[$eventType->value];
        }

        $template = 'when%s';
        $methodName = sprintf($template, $eventType->value);

        if (!new ReflectionClass(objectOrClass: $this->class)->hasMethod($methodName)) {
            throw new EventHandlerMethodNotFound(methodName: $methodName, aggregateClass: $this->class);
        }

        $isPrivateToScope = method_exists($this->scope, $methodName)
            && new ReflectionMethod(objectOrMethod: $this->scope, method: $methodName)->isPrivate();

        return $this->methods[$eventType->value] = new ReflectionMethod(
            objectOrMethod: $isPrivateToScope ? $this->scope : $this->class,
            method: $methodName
        );
    }
}
