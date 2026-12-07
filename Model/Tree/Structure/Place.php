<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

/**
 * Where in a menu's tree a part stands
 *
 * A kind of part answers in which places it may stand; the kind of the part above decides the place of its children.
 */
enum Place: string
{
    /** The bar */
    case TopLevel = 'top';

    /** Under an item whose submenu is a dropdown */
    case Dropdown = 'dropdown';

    /** Under an item whose submenu is a panel of columns */
    case Panel = 'panel';

    /** Inside a column */
    case Column = 'column';

    /** Inside a block */
    case Block = 'block';
}
