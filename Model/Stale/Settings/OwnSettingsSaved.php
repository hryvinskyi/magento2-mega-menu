<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Stale\Settings;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;

/**
 * The module's own settings saved with a value changed: the written menus are marked stale, and the pages of every
 * store view of the saved scope are purged at once
 *
 * The settings decide how a menu is printed and whether one is printed at all, and the pages of a store view carry
 * its header tag whether or not a menu is in them. Menus, versions and schedules are left as they were.
 */
class OwnSettingsSaved implements SettingsSavedInterface
{
    /**
     * @param StaleMarksInterface $marks
     * @param CachePurgerInterface $purger
     * @param MenuCacheTagsInterface $tags
     * @param ShopStoreViewsInterface $storeViews
     */
    public function __construct(
        private readonly StaleMarksInterface $marks,
        private readonly CachePurgerInterface $purger,
        private readonly MenuCacheTagsInterface $tags,
        private readonly ShopStoreViewsInterface $storeViews
    ) {
    }

    /**
     * @inheritDoc
     */
    public function saved(?int $websiteId, ?int $storeId, ?array $changedPaths): void
    {
        if ($changedPaths === []) {
            return;
        }
        $this->marks->mark(MenuWritingInterface::SETTINGS);
        $this->purger->purge(array_map(
            fn (int $storeView): string => $this->tags->ofHeader($storeView),
            $this->storeViewsOf($websiteId, $storeId)
        ));
    }

    /**
     * The store views a scope of the configuration covers
     *
     * @param int|null $websiteId
     * @param int|null $storeId
     * @return list<int>
     */
    private function storeViewsOf(?int $websiteId, ?int $storeId): array
    {
        if ($storeId !== null) {
            return [$storeId];
        }

        return $websiteId !== null ? $this->storeViews->ofWebsite($websiteId) : $this->storeViews->all();
    }
}
