<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\LiveChange;

/**
 * What the written menus do for each reason what a storefront shows of a menu changed, each reaction found by the
 * reason it answers; a reason without a reaction asks nothing of them
 */
class LiveChangeReactions
{
    /**
     * @param array<string,LiveChangeReactionInterface> $reactions Reason → reaction
     */
    public function __construct(private readonly array $reactions = [])
    {
    }

    /**
     * React to a change for its reason
     *
     * @param int $menuId
     * @param string $reason
     * @param list<int> $storeIds The store views whose header changed hands
     * @return void
     */
    public function react(int $menuId, string $reason, array $storeIds): void
    {
        ($this->reactions[$reason] ?? null)?->react($menuId, $reason, $storeIds);
    }
}
