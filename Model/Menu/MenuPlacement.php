<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewPresenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;

/**
 * Where a menu may be placed: in the header or by hand, serving store views of the shop; a menu for the header
 * serves at least one
 *
 * The rules are checked in that order, so a request that breaks several is refused for the first. Each refusal
 * names the path of the value it refuses, as a placement is edited: the place, or the store views.
 */
class MenuPlacement
{
    public const PATH_PLACE = 'placement.place';
    public const PATH_STORES = 'placement.stores';
    private const PLACES = [MenuInterface::PLACE_HEADER, MenuInterface::PLACE_MANUAL];

    /**
     * @param StoreViewPresenceInterface $storeViews
     */
    public function __construct(private readonly StoreViewPresenceInterface $storeViews)
    {
    }

    /**
     * Refuse a place and store views a menu cannot have
     *
     * @param string $place
     * @param list<int> $storeIds
     * @return void
     * @throws MenuRefusedException With the reason "unknown place", "unknown store view" or "no store view"
     */
    public function check(string $place, array $storeIds): void
    {
        if (!in_array($place, self::PLACES, true)) {
            throw new MenuRefusedException(
                __('A menu is placed in the header or by hand, not "%1".', $place),
                MenuRefusal::UnknownPlace,
                path: self::PATH_PLACE
            );
        }
        foreach ($storeIds as $storeId) {
            if (!$this->storeViews->exists($storeId)) {
                throw new MenuRefusedException(
                    __('The shop has no store view with the id %1.', $storeId),
                    MenuRefusal::UnknownStoreView,
                    path: self::PATH_STORES
                );
            }
        }
        if ($place === MenuInterface::PLACE_HEADER && $storeIds === []) {
            throw new MenuRefusedException(
                __('A menu for the header needs at least one store view.'),
                MenuRefusal::NoStoreView,
                path: self::PATH_STORES
            );
        }
    }
}
