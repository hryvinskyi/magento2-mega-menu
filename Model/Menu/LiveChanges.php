<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Magento\Framework\Event\ManagerInterface;

/**
 * Tells the shop that what a storefront shows of a menu may have changed
 *
 * The pages of every store view whose header changed hands are purged, and the event
 * `hryvinskyi_mega_menu_live_changed` is fired with `menu_id` (int), `reason` (string: `published`, `placed`,
 * `renamed`, `deleted` or `switched`, the last one for a campaign saved or deleted on a live menu) and
 * `store_ids` (the store views whose header changed, a list of ints in ascending order,
 * empty when none did). Call it once the change has committed: a listener reads the stored menu, and a page
 * cached before the commit would otherwise keep the old header.
 */
class LiveChanges
{
    public const EVENT = 'hryvinskyi_mega_menu_live_changed';
    public const PLACED = 'placed';
    public const RENAMED = 'renamed';
    public const DELETED = 'deleted';

    /**
     * @param CachePurgerInterface $purger
     * @param MenuCacheTagsInterface $tags
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        private readonly CachePurgerInterface $purger,
        private readonly MenuCacheTagsInterface $tags,
        private readonly ManagerInterface $eventManager
    ) {
    }

    /**
     * Purge the headers that changed hands and tell the listeners
     *
     * @param int $menuId
     * @param string $reason What changed: one of this class's reasons, or another a publishing use case names
     * @param list<int> $storeIds The store views whose header changed hands
     * @return void
     */
    public function announce(int $menuId, string $reason, array $storeIds): void
    {
        $storeIds = array_values(array_unique($storeIds));
        sort($storeIds);
        $this->purger->purge(array_map(
            fn (int $storeId): string => $this->tags->ofHeader($storeId),
            $storeIds
        ));
        $this->eventManager->dispatch(self::EVENT, [
            'menu_id' => $menuId,
            'reason' => $reason,
            'store_ids' => $storeIds,
        ]);
    }
}
