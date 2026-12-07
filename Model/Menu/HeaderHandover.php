<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;

/**
 * When a menu takes the header of a store view and when it gives it back
 *
 * A live menu for the header holds the header of every store view it serves, and of no other. A menu placed by
 * hand holds none. A menu never published holds none either: it takes its headers when it is published.
 */
class HeaderHandover
{
    /**
     * Get the store views whose header a menu holds after it was placed
     *
     * @param string $place Where the menu is placed now
     * @param list<int> $served The store views it serves now
     * @param bool $live Whether a version of it is live
     * @return list<int>
     */
    public function taken(string $place, array $served, bool $live): array
    {
        if (!$live || $place !== MenuInterface::PLACE_HEADER) {
            return [];
        }

        return array_values(array_unique($served));
    }

    /**
     * Get the store views whose header a menu gives back
     *
     * @param list<int> $held The store views whose header it held before
     * @param list<int> $taken The store views whose header it holds now
     * @return list<int>
     */
    public function givenBack(array $held, array $taken): array
    {
        return array_values(array_diff($held, $taken));
    }
}
