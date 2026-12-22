<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

/**
 * The export file of menus: its members and its limits
 *
 * ```
 * {"mega_menu_export": 1, "shop": "<host>", "exported_at": "Y-m-d H:i:s",
 *  "menus": [{"code", "name", "place", "design", "regular": {"v", "kids"},
 *             "campaigns": [{"name", "starts_at", "ends_at", "changes"}]}]}
 * ```
 *
 * The first member names the format and holds its number. Every reference is in its portable form, so the file
 * holds no row id of the shop it came from. A campaign has both `starts_at` and `ends_at` or neither: a campaign
 * without them is not scheduled. The largest file read is the import contract's
 * `MenuImportInterface::MAX_BYTES`.
 */
class ExportFormat
{
    /**
     * The first member of every export file
     */
    public const MARKER = 'mega_menu_export';

    /**
     * The number of the format this module writes and the highest it reads
     */
    public const VERSION = 1;

    /**
     * How deep a file may nest
     */
    public const MAX_DEPTH = 40;

    public const MAX_MENUS = 50;
    public const MAX_CAMPAIGNS = 50;

    /**
     * The most references a file may hold, in its trees and its changes together; a large menu holds a few hundred
     */
    public const MAX_REFERENCES = 5000;

    /**
     * How many times a tree is built again because a field refused an address kept in it; past that, every address
     * still kept in the tree is left out in one go
     */
    public const MAX_KEEP_ROUNDS = 10;

    public const SHOP = 'shop';
    public const EXPORTED_AT = 'exported_at';
    public const MENUS = 'menus';
    public const CODE = 'code';
    public const NAME = 'name';
    public const PLACE = 'place';
    public const DESIGN = 'design';
    public const REGULAR = 'regular';
    public const CAMPAIGNS = 'campaigns';
    public const STARTS_AT = 'starts_at';
    public const ENDS_AT = 'ends_at';
    public const CHANGES = 'changes';
    public const KIDS = 'kids';

    /**
     * How an instant is written: in UTC, to the second
     */
    public const INSTANT = 'Y-m-d H:i:s';
}
