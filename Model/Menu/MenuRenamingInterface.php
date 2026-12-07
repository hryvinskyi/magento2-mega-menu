<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * Writes the name of a menu of the shop; the write records who renamed it and when, in UTC
 */
interface MenuRenamingInterface
{
    /**
     * Rename a menu; its identifier stays as it is
     *
     * @param int $menuId
     * @param string $name
     * @param string $actor
     * @return void
     */
    public function rename(int $menuId, string $name, string $actor): void;
}
