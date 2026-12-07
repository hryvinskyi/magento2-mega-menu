<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Log\MenuLogInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPlacesInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuWriterInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Writes menus for store views: each store view through `PairWriter`, then one purge of the tags of what changed and
 * one line of the log for the menu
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

    /**
     * @param MenuRepositoryInterface $menus
     * @param PairWriter $pairs
     * @param WrittenPlacesInterface $store
     * @param CachePurgerInterface $purger
     * @param MenuLogInterface $log
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly PairWriter $pairs,
        private readonly WrittenPlacesInterface $store,
        private readonly CachePurgerInterface $purger,
        private readonly MenuLogInterface $log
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
        foreach ($storeIds as $storeId) {
            try {
                $written = $this->pairs->write($menuId, $storeId);
            } catch (\Throwable $failure) {
                if ($onFailure === null) {
                    throw $failure;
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
        $this->purger->purge($tags);
        if ($changed !== []) {
            $this->log->record(self::LOGGED, [
                'menu' => $menu->getCode(),
                'store_ids' => $changed,
                'reason' => $reason,
                'tags' => $tags,
            ]);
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
