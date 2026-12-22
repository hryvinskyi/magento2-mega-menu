<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewPresenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuPlacementFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The placement a draft stores, in its stored form `{"place": "header", "stores": [1, 2]}`, and as it reads back
 *
 * A draft that stores none is placed where the menu is now, which is what every draft saved before drafts carried
 * a placement means. A store view deleted since the placement was saved is left out, the way deleting a store view
 * takes it off the menu's own store views, so publishing never places a menu in a store view the shop no longer has.
 */
class StoredPlacement
{
    private const PLACE = 'place';
    private const STORES = 'stores';

    /**
     * @param MenuRepositoryInterface $menus
     * @param MenuPlacementFactoryInterface $placements
     * @param StoreViewPresenceInterface $storeViews
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuPlacementFactoryInterface $placements,
        private readonly StoreViewPresenceInterface $storeViews
    ) {
    }

    /**
     * Get the stored form of a placement
     *
     * @param MenuPlacementInterface $placement
     * @return string
     */
    public function print(MenuPlacementInterface $placement): string
    {
        return json_encode(
            [self::PLACE => $placement->getPlace(), self::STORES => $placement->getStoreIds()],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    /**
     * Get where a menu's draft places it
     *
     * @param int $menuId
     * @param string|null $stored The draft's stored placement; null when it stores none
     * @return MenuPlacementInterface
     * @throws NoSuchEntityException When the draft stores no placement and the menu is gone
     * @throws \UnexpectedValueException When the stored placement does not read
     */
    public function of(int $menuId, ?string $stored): MenuPlacementInterface
    {
        if ($stored === null) {
            $menu = $this->menus->get($menuId);

            return $this->placements->create($menu->getPlace(), $menu->getStoreIds());
        }
        $read = json_decode($stored, true);
        $place = is_array($read) ? ($read[self::PLACE] ?? null) : null;
        $stores = is_array($read) ? ($read[self::STORES] ?? null) : null;
        $ids = is_array($stores) ? array_values(array_filter($stores, is_int(...))) : [];
        if (!is_string($place) || !is_array($stores) || $ids !== $stores) {
            throw new \UnexpectedValueException(
                sprintf('The placement stored with the draft of menu %d does not read.', $menuId)
            );
        }

        return $this->placements->create(
            $place,
            array_values(array_filter($ids, fn (int $storeId): bool => $this->storeViews->exists($storeId)))
        );
    }
}
