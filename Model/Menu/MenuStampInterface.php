<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Records who last changed a menu of the shop, and when; the instant is in UTC
 */
interface MenuStampInterface
{
    /**
     * Record that a menu changed now, and who changed it
     *
     * @param int $menuId
     * @param string $actor
     * @return void
     */
    public function touch(int $menuId, string $actor): void;
}
