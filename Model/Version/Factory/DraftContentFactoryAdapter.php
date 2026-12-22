<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version\Factory;

use Hryvinskyi\MegaMenu\Model\Version\DraftContentFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;

/**
 * Delegates to the generated factory of draft contents
 *
 * The content is created empty and filled afterwards: the compiled container drops a null passed to the generated
 * factory and would hand a container instance in place of a placement left out.
 */
class DraftContentFactoryAdapter implements DraftContentFactoryInterface
{
    /**
     * @param DraftContentFactory $contents
     */
    public function __construct(private readonly DraftContentFactory $contents)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        TreeInterface $tree,
        MenuDesignInterface $design,
        ?MenuPlacementInterface $placement = null
    ): DraftContentInterface {
        return $this->contents->create()->withContent($tree, $design, $placement);
    }
}
