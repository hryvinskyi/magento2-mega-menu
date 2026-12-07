<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\Management\CreateMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\DeleteMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\DuplicateMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\PlaceMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\RenameMenu;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;

/**
 * The life of a menu before and beside publishing, each step a use case of its own
 */
class MenuManagement implements MenuManagementInterface
{
    /**
     * @param CreateMenu $creating
     * @param RenameMenu $renaming
     * @param DuplicateMenu $duplicating
     * @param PlaceMenu $placing
     * @param DeleteMenu $deleting
     */
    public function __construct(
        private readonly CreateMenu $creating,
        private readonly RenameMenu $renaming,
        private readonly DuplicateMenu $duplicating,
        private readonly PlaceMenu $placing,
        private readonly DeleteMenu $deleting
    ) {
    }

    /**
     * @inheritDoc
     */
    public function create(NewMenuInterface $newMenu, string $actor): MenuInterface
    {
        return $this->creating->create($newMenu, $actor);
    }

    /**
     * @inheritDoc
     */
    public function rename(int $menuId, string $name, string $actor): MenuInterface
    {
        return $this->renaming->rename($menuId, $name, $actor);
    }

    /**
     * @inheritDoc
     */
    public function duplicate(int $menuId, string $actor): MenuInterface
    {
        return $this->duplicating->duplicate($menuId, $actor);
    }

    /**
     * @inheritDoc
     */
    public function place(int $menuId, string $place, array $storeIds, string $actor): MenuInterface
    {
        return $this->placing->place($menuId, $place, $storeIds, $actor);
    }

    /**
     * @inheritDoc
     */
    public function delete(int $menuId, string $actor): void
    {
        $this->deleting->delete($menuId);
    }
}
