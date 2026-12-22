<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;

/**
 * The menus' cache tags: `mgm_<menu>` for a bar, `mgm_s_<menu>` for its submenus, `mgm_st_<menu>` for the
 * stylesheet of its own design, `mgm_h_<store view>` for the pages of a store view
 */
class MenuCacheTags implements MenuCacheTagsInterface
{
    private const MENU = 'mgm_';
    private const SUBMENUS = 'mgm_s_';
    private const STYLES = 'mgm_st_';
    private const HEADER = 'mgm_h_';

    /**
     * @inheritDoc
     */
    public function ofMenu(int $menuId): string
    {
        return self::MENU . $menuId;
    }

    /**
     * @inheritDoc
     */
    public function ofSubmenus(int $menuId): string
    {
        return self::SUBMENUS . $menuId;
    }

    /**
     * @inheritDoc
     */
    public function ofStyles(int $menuId): string
    {
        return self::STYLES . $menuId;
    }

    /**
     * @inheritDoc
     */
    public function ofHeader(int $storeId): string
    {
        return self::HEADER . $storeId;
    }
}
