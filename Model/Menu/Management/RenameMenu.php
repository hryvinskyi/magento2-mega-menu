<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Management;

use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuRenamingInterface;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Gives a menu another name; its identifier never changes, since whatever names the menu by it keeps working
 *
 * A page prints the name as the accessible name of the menu, so once the new name is stored a live menu announces
 * the change; no header changes hands. A menu that is not live announces nothing.
 */
class RenameMenu
{
    /**
     * @param MenuName $names
     * @param MenuRenamingInterface $store
     * @param MenuRepositoryInterface $menus
     * @param CurrentRegular $current
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly MenuName $names,
        private readonly MenuRenamingInterface $store,
        private readonly MenuRepositoryInterface $menus,
        private readonly CurrentRegular $current,
        private readonly LiveChanges $changes
    ) {
    }

    /**
     * Rename a menu
     *
     * @param int $menuId
     * @param string $name
     * @param string $actor
     * @return MenuInterface
     * @throws MenuRefusedException When the name is empty
     * @throws NoSuchEntityException When the menu does not exist
     */
    public function rename(int $menuId, string $name, string $actor): MenuInterface
    {
        $name = $this->names->checked($name);
        $this->menus->get($menuId);
        $this->store->rename($menuId, $name, $actor);
        if ($this->current->isLive($menuId)) {
            $this->changes->announce($menuId, LiveChanges::RENAMED, []);
        }

        return $this->menus->get($menuId);
    }
}
