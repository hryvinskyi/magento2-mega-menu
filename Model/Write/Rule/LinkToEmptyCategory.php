<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Rule;

use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;

/**
 * An item or a link that leads to a category with nothing to buy is left out, when the shop says so
 *
 * Only a category that is available is judged. Nothing else an item may lead to, a CMS page or an address, is.
 */
class LinkToEmptyCategory
{
    /**
     * @param LeftOutLinksInterface $config
     * @param EmptyCategory $empty
     */
    public function __construct(
        private readonly LeftOutLinksInterface $config,
        private readonly EmptyCategory $empty
    ) {
    }

    /**
     * Whether what leads there is left out of the menu of a store view
     *
     * @param ResolvedLinkInterface $link
     * @param int $storeId
     * @return bool
     */
    public function isLeftOut(ResolvedLinkInterface $link, int $storeId): bool
    {
        $categoryId = $link->getCategoryId();

        return $categoryId !== null
            && $link->isAvailable()
            && $this->config->leavesOutEmpty()
            && $this->empty->isEmpty($storeId, $categoryId);
    }
}
