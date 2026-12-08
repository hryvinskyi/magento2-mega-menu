<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\DraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The whole menu of a menu's draft, written for a store view
 *
 * The same write a published menu goes through, over the draft's tree instead of the live one, and the result is
 * handed back rather than stored: no written row, no stale mark and no cached page thrown away.
 */
class DraftMenu implements DraftMenuInterface
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param DraftStoreInterface $versions
     * @param MenuBuilder $builder
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly DraftStoreInterface $versions,
        private readonly MenuBuilder $builder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function menuOf(int $menuId, int $storeId): WrittenMenuInterface
    {
        $menu = $this->menus->get($menuId);
        $draft = $this->versions->draftOf($menuId)?->getTree()
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));

        return $this->builder->build($menu, $draft, $storeId);
    }
}
