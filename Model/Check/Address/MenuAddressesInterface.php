<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * The addresses outside the shop that the menus link to
 */
interface MenuAddressesInterface
{
    /**
     * Get every absolute http and https address of every menu's draft, live regular version and campaigns
     *
     * @return list<string> Each once
     */
    public function all(): array;
}
