<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Lets one writer of a menu wait for another
 */
interface MenuLockInterface
{
    /**
     * Lock a menu's row until the transaction that holds the lock ends
     *
     * Another writer that locks the same menu waits until then, so two changes of one menu run one after the other
     * and the second reads what the first wrote. Call it inside a transaction.
     *
     * @param int $menuId
     * @return bool False when no menu has the id
     */
    public function lock(int $menuId): bool;
}
