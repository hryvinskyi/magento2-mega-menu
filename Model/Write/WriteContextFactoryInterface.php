<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Creates the facts of a write; it creates one object from its arguments and computes nothing
 */
interface WriteContextFactoryInterface
{
    /**
     * The facts of a write for a store view, inside a tab or not
     *
     * @param int $storeId
     * @param string $storeCode
     * @param int $websiteId
     * @param int|null $tabCategoryId the category of the tab being written; null outside a tab
     * @param bool $emptyParts whether a column without a block and a block with nothing to show are written too
     * @return WriteContextInterface
     */
    public function context(
        int $storeId,
        string $storeCode,
        int $websiteId,
        ?int $tabCategoryId,
        bool $emptyParts = false
    ): WriteContextInterface;
}
