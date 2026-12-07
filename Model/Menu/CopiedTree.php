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
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;

/**
 * The tree a copy of a menu starts from: that of the regular version in effect now, or the menu's draft when the
 * menu was never published
 *
 * Campaigns are not copied: a copy starts from the regular version alone.
 */
class CopiedTree
{
    /**
     * @param DraftStoreInterface $versions
     * @param CurrentRegular $current
     */
    public function __construct(
        private readonly DraftStoreInterface $versions,
        private readonly CurrentRegular $current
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
        return $this->current->of($menuId)?->getTree()
            ?? $this->versions->draftOf($menuId)?->getTree()
            ?? throw new MenuRefusedException(
                __('No menu has the id %1.', $menuId),
                MenuRefusal::UnknownSource
            );
    }
}
