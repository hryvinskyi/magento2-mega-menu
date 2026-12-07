<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Exception\MenuBeingWrittenException;

/**
 * Lets one writer at a time write one menu for one store view
 *
 * Every writer of a pair — a publish, a placing, a switch, the scheduled pass, the first request that finds the menu
 * missing — reads the shop and stores what it made of it inside this, so that of two writes the one that read the
 * newer state is the one stored. What was read before the turn came is worth nothing: the shop may have moved on
 * while the writer waited.
 */
interface PairLockInterface
{
    /**
     * Do something while nothing else writes this menu for this store view
     *
     * @template TResult
     * @param int $menuId
     * @param int $storeId
     * @param callable():TResult $work Reads the state of the shop and stores what it makes of it
     * @return TResult What the work answered
     * @throws MenuBeingWrittenException When the turn did not come in time; the work was not done at all
     */
    public function whileWriting(int $menuId, int $storeId, callable $work): mixed;
}
