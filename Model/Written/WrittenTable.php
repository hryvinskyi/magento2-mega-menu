<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

/**
 * The name of the table that keeps the written menus, and of its columns
 */
class WrittenTable
{
    public const NAME = 'hryvinskyi_mega_menu_written';

    public const MENU_ID = 'menu_id';
    public const STORE_ID = 'store_id';
    public const REVISION = 'revision';
    public const BAR_HASH = 'bar_hash';
    public const SUBMENUS_HASH = 'submenus_hash';
    public const STYLES_HASH = 'styles_hash';
    public const RULES = 'rules';
    public const FLAGS = 'flags';
    public const DOCUMENT = 'document';
    public const RULE_DATES = 'rule_dates';
    public const NEXT_CHANGE_AT = 'next_change_at';
    public const WRITTEN_AT = 'written_at';
    public const CHECKED_ON = 'checked_on';
}
