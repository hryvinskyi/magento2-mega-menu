<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Menu\Placement;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuPlacementFactoryInterface;

/**
 * Builds a menu's placement, as the generated factory does in the shop
 */
class PlacementFactoryFake implements MenuPlacementFactoryInterface
{
    public function create(string $place, array $storeIds): MenuPlacementInterface
    {
        return (new Placement())->withPlacement($place, $storeIds);
    }
}
