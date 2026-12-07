<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Management;

use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacement;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Seed\MenuSeeds;
use Hryvinskyi\MegaMenu\Model\Menu\StartingDesign;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;

/**
 * Creates a menu as a draft whose tree starts from the chosen seed
 *
 * A request is refused for the first rule it breaks, in this order: the name, the place, the store views, the
 * seed, the menu to copy, and last the identifier the name gives, which the database refuses when another menu has
 * it. A new menu changes nothing a storefront shows: it has no live version, so it takes no header.
 */
class CreateMenu
{
    /**
     * @param MenuName $names
     * @param MenuPlacement $placements
     * @param MenuSeeds $seeds
     * @param StartingDesign $designs
     * @param MenuCode $codes
     * @param MenuCreationInterface $store
     * @param MenuRepositoryInterface $menus
     */
    public function __construct(
        private readonly MenuName $names,
        private readonly MenuPlacement $placements,
        private readonly MenuSeeds $seeds,
        private readonly StartingDesign $designs,
        private readonly MenuCode $codes,
        private readonly MenuCreationInterface $store,
        private readonly MenuRepositoryInterface $menus
    ) {
    }

    /**
     * Create a menu
     *
     * @param NewMenuInterface $newMenu
     * @param string $actor
     * @return MenuInterface
     * @throws MenuRefusedException
     */
    public function create(NewMenuInterface $newMenu, string $actor): MenuInterface
    {
        $name = $this->names->checked($newMenu->getName());
        $this->placements->check($newMenu->getPlace(), $newMenu->getStoreIds());
        $seed = $this->seeds->get($newMenu->getSeed()) ?? throw new MenuRefusedException(
            __('No way to start a menu has the code "%1".', $newMenu->getSeed()),
            MenuRefusal::UnknownSeed
        );
        $design = $this->designs->of($newMenu);
        $draft = $seed->seed($newMenu);
        $menuId = $this->store->insert(
            $this->codes->fromName($name),
            $name,
            $newMenu->getPlace(),
            $newMenu->getStoreIds(),
            $design,
            $draft,
            $actor
        );

        return $this->menus->get($menuId);
    }
}
