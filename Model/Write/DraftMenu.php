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
 * The same write a published menu goes through, over the draft's tree and Design instead of the live ones, and the
 * result is handed back rather than stored: no written row, no stale mark and no cached page thrown away.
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
        return $this->written($menuId, $storeId, false);
    }

    /**
     * @inheritDoc
     */
    public function editedMenuOf(int $menuId, int $storeId): WrittenMenuInterface
    {
        return $this->written($menuId, $storeId, true);
    }

    /**
     * The menu of the draft, with or without the parts that show nothing
     *
     * @param int $menuId
     * @param int $storeId
     * @param bool $emptyParts
     * @return WrittenMenuInterface
     * @throws NoSuchEntityException
     * @throws \JsonException
     */
    private function written(int $menuId, int $storeId, bool $emptyParts): WrittenMenuInterface
    {
        $menu = $this->menus->get($menuId);
        $draft = $this->versions->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        $tree = $draft->getTree()
            ?? throw new \LogicException(sprintf('The draft of menu %d holds no tree.', $menuId));
        $design = $draft->getDesign()
            ?? throw new \LogicException(sprintf('The draft of menu %d holds no Design.', $menuId));

        return $this->builder->build($menu, $tree, $design, $storeId, $emptyParts);
    }
}
