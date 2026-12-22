<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;

/**
 * What one save of a menu's draft stores, immutable
 *
 * A new instance holds nothing. The content arrives through withContent(), which answers a copy, so nothing a
 * person sent travels to the generated factory as a constructor argument.
 */
class DraftContent implements DraftContentInterface
{
    /**
     * @var TreeInterface|null
     */
    private ?TreeInterface $tree = null;

    /**
     * @var MenuDesignInterface|null
     */
    private ?MenuDesignInterface $design = null;

    /**
     * @var MenuPlacementInterface|null
     */
    private ?MenuPlacementInterface $placement = null;

    /**
     * A copy holding this content
     *
     * @param TreeInterface $tree
     * @param MenuDesignInterface $design
     * @param MenuPlacementInterface|null $placement Null to leave the menu's placement as it is
     * @return self
     */
    public function withContent(
        TreeInterface $tree,
        MenuDesignInterface $design,
        ?MenuPlacementInterface $placement
    ): self {
        $copy = clone $this;
        $copy->tree = $tree;
        $copy->design = $design;
        $copy->placement = $placement;

        return $copy;
    }

    /**
     * @inheritDoc
     *
     * @throws \LogicException When the content was never filled, which no factory hands out
     */
    public function getTree(): TreeInterface
    {
        return $this->tree ?? throw new \LogicException('The draft content holds no tree: it was never filled.');
    }

    /**
     * @inheritDoc
     *
     * @throws \LogicException When the content was never filled, which no factory hands out
     */
    public function getDesign(): MenuDesignInterface
    {
        return $this->design ?? throw new \LogicException('The draft content holds no Design: it was never filled.');
    }

    /**
     * @inheritDoc
     */
    public function getPlacement(): ?MenuPlacementInterface
    {
        return $this->placement;
    }
}
