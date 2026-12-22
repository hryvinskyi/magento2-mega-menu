<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuDesignReaderInterface;

/**
 * The Design a new menu starts with: the Design of the version its copy starts from when it names a menu to copy,
 * otherwise the defaults
 */
class StartingDesign
{
    /**
     * @param CopiedTree $copies
     * @param MenuDesignReaderInterface $designs
     */
    public function __construct(
        private readonly CopiedTree $copies,
        private readonly MenuDesignReaderInterface $designs
    ) {
    }

    /**
     * Get the Design a new menu starts with
     *
     * @param NewMenuInterface $newMenu
     * @return MenuDesignInterface
     * @throws MenuRefusedException With the reason "unknown source" when the menu named to copy does not exist
     */
    public function of(NewMenuInterface $newMenu): MenuDesignInterface
    {
        $source = $newMenu->getCopyOf();

        return $source === null ? $this->designs->defaults() : $this->copies->content($source)->getDesign();
    }
}
