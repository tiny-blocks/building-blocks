<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRoot;
use TinyBlocks\BuildingBlocks\Aggregate\EventualAggregateRootBehavior;

final class Shipment implements EventualAggregateRoot
{
    use EventualAggregateRootBehavior;

    private function __construct(private readonly ShipmentId $id)
    {
    }

    public static function dispatch(ShipmentId $id): Shipment
    {
        $shipment = new Shipment(id: $id);
        $shipment->pushEvent(event: new ShipmentDispatched());

        return $shipment;
    }

    public function aggregateType(): string
    {
        return 'Delivery';
    }
}
