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
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The Design a new menu starts with: the Design of the menu it names to copy, otherwise the defaults
 */
class StartingDesign
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param MenuDesignReader $designs
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuDesignReader $designs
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
        if ($source === null) {
            return $this->designs->defaults();
        }
        try {
            return $this->menus->get($source)->getDesign();
        } catch (NoSuchEntityException $missing) {
            throw new MenuRefusedException(
                __('No menu has the id %1.', $source),
                MenuRefusal::UnknownSource,
                '',
                $missing
            );
        }
    }
}
