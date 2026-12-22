<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * The store view a visitor of the shop's default website is shown first, whose language titles typed for every
 * store view are written in
 */
interface DefaultStoreViewInterface
{
    /**
     * The shop's default store view
     *
     * @return int 0, the default scope, for a shop that has no store view yet
     */
    public function defaultStoreId(): int;
}
