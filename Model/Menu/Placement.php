<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;

/**
 * Where a menu is placed and the store views it serves, immutable
 *
 * A new instance holds nothing. The placement arrives through withPlacement(), which answers a copy: the store views
 * are a list a person sent, and the container's object factory would read an array argument as wiring.
 */
class Placement implements MenuPlacementInterface
{
    /**
     * @var string
     */
    private string $place = MenuInterface::PLACE_HEADER;

    /**
     * @var list<int>
     */
    private array $storeIds = [];

    /**
     * A copy holding this placement
     *
     * @param string $place
     * @param list<int> $storeIds
     * @return self
     */
    public function withPlacement(string $place, array $storeIds): self
    {
        $copy = clone $this;
        $copy->place = $place;
        $copy->storeIds = array_values(array_unique($storeIds));

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getPlace(): string
    {
        return $this->place;
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }
}
