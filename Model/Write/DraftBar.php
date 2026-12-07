<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\DraftBarInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The bar of a menu's draft, written for a store view
 */
class DraftBar implements DraftBarInterface
{
    /**
     * @param DraftStoreInterface $versions
     * @param BarWriter $bars
     */
    public function __construct(
        private readonly DraftStoreInterface $versions,
        private readonly BarWriter $bars
    ) {
    }

    /**
     * @inheritDoc
     */
    public function barOf(int $menuId, int $storeId): array
    {
        $draft = $this->versions->draftOf($menuId)?->getTree()
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));

        return $this->bars->bar($draft, $storeId);
    }
}
