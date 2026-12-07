<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

/**
 * The names of the tables that keep the menus, and of their columns, shared by the reader and the writer
 */
class MenuTables
{
    public const MENU = 'hryvinskyi_mega_menu';
    public const MENU_STORE = 'hryvinskyi_mega_menu_store';
    public const HEADER = 'hryvinskyi_mega_menu_header';

    public const MENU_ID = 'menu_id';
    public const CODE = 'code';
    public const NAME = 'name';
    public const PLACE = 'place';
    public const DESIGN = 'design';
    public const UPDATED_AT = 'updated_at';
    public const UPDATED_BY = 'updated_by';
    public const STORE_ID = 'store_id';
}
