<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;

/**
 * One menu of an export file as an import created it, with the versions and the links it arrived with
 */
class ArrivedMenu implements ArrivedMenuInterface
{
    /**
     * @param MenuInterface $menu
     * @param int $versions
     * @param int $links
     */
    public function __construct(
        private readonly MenuInterface $menu,
        private readonly int $versions,
        private readonly int $links
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getMenu(): MenuInterface
    {
        return $this->menu;
    }

    /**
     * @inheritDoc
     */
    public function getVersions(): int
    {
        return $this->versions;
    }

    /**
     * @inheritDoc
     */
    public function getLinks(): int
    {
        return $this->links;
    }
}
