<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * What the engine needs to know about the shop's CMS blocks
 */
interface CmsBlockReaderInterface
{
    /**
     * The row ID of the enabled block with an identifier that is assigned to the store view
     *
     * A block assigned to the store view itself wins over one assigned to every store view.
     *
     * @param int $storeId
     * @param string $identifier
     * @return int|null Null when no such block exists
     */
    public function idOf(int $storeId, string $identifier): ?int;
}
