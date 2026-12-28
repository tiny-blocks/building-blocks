<?php

declare(strict_types=1);

namespace Test\TinyBlocks\BuildingBlocks\Models;

use TinyBlocks\BuildingBlocks\Aggregate\EventSourcingRootBehavior;

final class RenewedCampaign extends BaseCampaign
{
    use EventSourcingRootBehavior;
}
