<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Version\DraftContent;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;

/**
 * Builds the content of a draft, as the generated factory does in the shop
 */
class DraftContentFactoryFake implements DraftContentFactoryInterface
{
    public function create(
        TreeInterface $tree,
        MenuDesignInterface $design,
        ?MenuPlacementInterface $placement = null
    ): DraftContentInterface {
        return (new DraftContent())->withContent($tree, $design, $placement);
    }
}
