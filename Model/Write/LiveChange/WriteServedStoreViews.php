<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\LiveChange;

use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPlacesInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes a menu that was published, placed or renamed for every store view it serves and every store view it has a
 * written menu for, the change's reason naming the write unless the wiring names the write itself
 *
 * The pages of the store views whose header changed hands were purged when the change was announced; the write
 * leaves their tag out rather than purging it twice. This runs after the change has committed, so nothing is thrown
 * back to the use case that announced it: a store view whose write fails is logged and the others are still written,
 * and a menu that cannot be read any more is logged. Either failure leaves a mark, so the next scheduled pass writes
 * the menus again.
 */
class WriteServedStoreViews implements LiveChangeReactionInterface
{
    private const FAILED = 'A mega menu could not be written after what is live of it changed.';

    /**
     * @param MenuRepositoryInterface $menus
     * @param WrittenPlacesInterface $store
     * @param MenuCacheTagsInterface $tags
     * @param MenuWritingInterface $writing
     * @param LoggerInterface $logger
     * @param StaleMarksInterface $marks
     * @param string $writtenFor The reason the write is given; empty for the reason of the change
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly WrittenPlacesInterface $store,
        private readonly MenuCacheTagsInterface $tags,
        private readonly MenuWritingInterface $writing,
        private readonly LoggerInterface $logger,
        private readonly StaleMarksInterface $marks,
        private readonly string $writtenFor = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    public function react(int $menuId, string $reason, array $storeIds): void
    {
        try {
            $served = [...$this->menus->get($menuId)->getStoreIds(), ...$this->store->storeIdsOf($menuId)];
            $served = array_values(array_unique($served));
            sort($served);
            $this->writing->writeFor(
                $menuId,
                $served,
                $this->writtenFor === '' ? $reason : $this->writtenFor,
                array_map(fn (int $storeId): string => $this->tags->ofHeader($storeId), $storeIds),
                function (int $storeId, \Throwable $failure) use ($menuId): void {
                    $this->failed(['menu_id' => $menuId, 'store_id' => $storeId, 'exception' => $failure]);
                }
            );
        } catch (\Throwable $failure) {
            $this->failed(['menu_id' => $menuId, 'store_ids' => $storeIds, 'exception' => $failure]);
        }
    }

    /**
     * Log a write that failed and leave a mark for the next scheduled pass
     *
     * @param array<string,mixed> $context
     * @return void
     */
    private function failed(array $context): void
    {
        $this->logger->error(self::FAILED, $context);
        try {
            $this->marks->mark(MenuWritingInterface::CATALOGUE);
        } catch (\Throwable $failure) {
            $this->logger->error(self::FAILED, ['exception' => $failure]);
        }
    }
}
