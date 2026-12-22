<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Factory;

use Hryvinskyi\MegaMenu\Model\Menu\PlacementFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuPlacementFactoryInterface;

/**
 * Delegates to the generated factory of placements
 *
 * The placement is created empty and filled afterwards: its store views are a list a person sent, which the
 * generated factory would read as wiring if it travelled as a constructor argument.
 */
class MenuPlacementFactoryAdapter implements MenuPlacementFactoryInterface
{
    /**
     * @param PlacementFactory $placements
     */
    public function __construct(private readonly PlacementFactory $placements)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $place, array $storeIds): MenuPlacementInterface
    {
        return $this->placements->create()->withPlacement($place, $storeIds);
    }
}
