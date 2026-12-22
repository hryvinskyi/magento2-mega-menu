<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Magento\Framework\Event\ManagerInterface;
use Psr\Log\LoggerInterface;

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
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CachePurgerInterface $purger,
        private readonly MenuCacheTagsInterface $tags,
        private readonly ManagerInterface $eventManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Purge the headers that changed hands and tell the listeners
     *
     * The change is stored already, so the listeners, one of which writes the menu for the storefront, are told also
     * when the purge fails. The purger keeps the tags of a failed purge for the next pass of the minute job.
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
        try {
            $this->purger->purge(array_map(
                fn (int $storeId): string => $this->tags->ofHeader($storeId),
                $storeIds
            ));
        } catch (\Throwable $failure) {
            $this->logger->error(
                'The cached headers of a mega menu could not be purged yet.',
                ['menu_id' => $menuId, 'store_ids' => $storeIds, 'exception' => $failure]
            );
        }
        $this->eventManager->dispatch(self::EVENT, [
            'menu_id' => $menuId,
            'reason' => $reason,
            'store_ids' => $storeIds,
        ]);
    }
}
