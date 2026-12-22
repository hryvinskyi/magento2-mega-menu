<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuWriterInterface;
use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Log\MenuLogInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPlacesInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Writes menus for store views: each store view through `PairWriter`, then one purge of the tags of what changed and
 * one line of the log for the menu
 *
 * The line names every tag cleaned for the write, those its caller cleaned before it included. A publish and a switch
 * have their line even when no written menu came out different; a write for another reason that changed nothing has
 * none.
 *
 * Every write builds the whole menu, figures included. A caller from outside the module writes without naming a
 * reason; its writes are logged as requested.
 *
 * The menu row read here answers two questions that do not depend on the turn of any pair: whether the menu still
 * exists, so that a menu that is gone is refused before any store view is written, and the menu's identifier for the
 * line of the log, which no change of the menu alters. Everything a written menu is made of — the name, the Design —
 * is read again by the writer of the pair, inside the turn of that pair.
 */
class MenuWriter implements MenuWriterInterface, MenuWritingInterface
{
    private const LOGGED = 'Menu written';
    private const UNPURGED = 'The pages of a mega menu written in part could not be purged yet.';

    /**
     * What the log says of a write that has its line whether or not a written menu changed, by its reason
     */
    private const ALWAYS_LOGGED = [self::PUBLISHED => 'Menu published', self::SWITCHED => 'Menu switched'];

    /**
     * @param MenuRepositoryInterface $menus
     * @param PairWriter $pairs
     * @param WrittenPlacesInterface $store
     * @param CachePurgerInterface $purger
     * @param MenuLogInterface $log
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly PairWriter $pairs,
        private readonly WrittenPlacesInterface $store,
        private readonly CachePurgerInterface $purger,
        private readonly MenuLogInterface $log,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException When the menu does not exist
     */
    public function write(int $menuId, int $storeId): bool
    {
        return $this->writeFor($menuId, [$storeId], self::REQUESTED) !== [];
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException When a menu disappears while it is written
     */
    public function writeAll(): int
    {
        return $this->writeEvery(self::REQUESTED);
    }

    /**
     * @inheritDoc
     */
    public function writeFor(
        int $menuId,
        array $storeIds,
        string $reason,
        array $purgedAlready = [],
        ?callable $onFailure = null
    ): array {
        $menu = $this->menus->get($menuId);
        $storeIds = array_values(array_unique($storeIds));
        sort($storeIds);
        $changed = [];
        $tags = [];
        $stoppedBy = null;
        foreach ($storeIds as $storeId) {
            try {
                $written = $this->pairs->write($menuId, $storeId);
            } catch (\Throwable $failure) {
                if ($onFailure === null) {
                    // What is written already is purged before the failure is passed on: written again it is unchanged.
                    $stoppedBy = $failure;
                    break;
                }
                $onFailure($storeId, $failure);
                continue;
            }
            if ($written !== []) {
                $changed[] = $storeId;
                $tags = [...$tags, ...$written];
            }
        }
        $tags = array_values(array_diff(array_unique($tags), $purgedAlready));
        try {
            $this->purger->purge($tags);
        } catch (\Throwable $unpurged) {
            if ($stoppedBy === null) {
                throw $unpurged;
            }
            // The purger keeps the tags for the minute job; why the writing stopped is told by its own failure only.
            $this->logger->error(self::UNPURGED, ['menu_id' => $menuId, 'tags' => $tags, 'exception' => $unpurged]);
        }
        if ($changed !== [] || isset(self::ALWAYS_LOGGED[$reason])) {
            $this->log->record(self::ALWAYS_LOGGED[$reason] ?? self::LOGGED, [
                'menu' => $menu->getCode(),
                'store_ids' => $changed,
                'reason' => $reason,
                'tags' => [...array_values(array_unique($purgedAlready)), ...$tags],
            ]);
        }
        if ($stoppedBy !== null) {
            throw $stoppedBy;
        }

        return $changed;
    }

    /**
     * @inheritDoc
     */
    public function writeEvery(string $reason, ?callable $onFailure = null): int
    {
        $changed = 0;
        foreach ($this->store->pairs() as $menuId => $storeIds) {
            try {
                $changed += count($this->writeFor(
                    $menuId,
                    $storeIds,
                    $reason,
                    [],
                    $onFailure === null
                        ? null
                        : static function (int $storeId, \Throwable $failure) use ($onFailure, $menuId): void {
                            $onFailure($menuId, $storeId, $failure);
                        }
                ));
            } catch (\Throwable $failure) {
                if ($onFailure === null) {
                    throw $failure;
                }
                $onFailure($menuId, null, $failure);
            }
        }

        return $changed;
    }
}
