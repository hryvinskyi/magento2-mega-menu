<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\LiveChange;

/**
 * What the written menus do when what a storefront shows of a menu changed for one reason
 *
 * Implementations fill the pool `LiveChangeReactions`, keyed by the reason they answer. The pages of the store views
 * whose header changed hands were purged before a reaction runs: a reaction does not purge them again.
 */
interface LiveChangeReactionInterface
{
    /**
     * React to a change
     *
     * @param int $menuId
     * @param string $reason
     * @param list<int> $storeIds The store views whose header changed hands
     * @return void
     */
    public function react(int $menuId, string $reason, array $storeIds): void;
}
