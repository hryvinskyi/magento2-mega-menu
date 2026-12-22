<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;

/**
 * What a copy of a menu starts from: the tree and the Design of the regular version in effect now, or of the menu's
 * draft when the menu was never published
 *
 * Both come from the one version copied, never one from each. Campaigns are not copied: a copy starts from the
 * regular version alone.
 */
class CopiedTree
{
    /**
     * @param DraftStoreInterface $versions
     * @param CurrentRegular $current
     * @param DraftContentFactoryInterface $contents
     */
    public function __construct(
        private readonly DraftStoreInterface $versions,
        private readonly CurrentRegular $current,
        private readonly DraftContentFactoryInterface $contents
    ) {
    }

    /**
     * Get the tree a copy of a menu starts from
     *
     * @param int $menuId The menu copied
     * @return TreeInterface
     * @throws MenuRefusedException With the reason "unknown source" when the menu does not exist
     */
    public function of(int $menuId): TreeInterface
    {
        return $this->content($menuId)->getTree();
    }

    /**
     * Get the tree and the Design a copy of a menu starts from
     *
     * @param int $menuId The menu copied
     * @return DraftContentInterface
     * @throws MenuRefusedException With the reason "unknown source" when the menu does not exist
     */
    public function content(int $menuId): DraftContentInterface
    {
        $copied = $this->copied($menuId);
        $tree = $copied->getTree();
        $design = $copied->getDesign();
        if ($tree === null || $design === null) {
            throw new \LogicException(sprintf('The version %d copied holds no tree or no Design.', $copied->getId()));
        }

        return $this->contents->create($tree, $design);
    }

    /**
     * The version a copy of a menu starts from
     *
     * @param int $menuId
     * @return VersionInterface
     * @throws MenuRefusedException
     */
    private function copied(int $menuId): VersionInterface
    {
        return $this->current->of($menuId)
            ?? $this->versions->draftOf($menuId)
            ?? throw new MenuRefusedException(
                __('No menu has the id %1.', $menuId),
                MenuRefusal::UnknownSource
            );
    }
}
