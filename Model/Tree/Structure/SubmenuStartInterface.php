<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\StartingPartInterface;

/**
 * What an item starts out holding when it is given a submenu, so the submenu shows something from the first moment
 */
interface SubmenuStartInterface
{
    /**
     * Get the parts the item starts with, in their order
     *
     * @return list<StartingPartInterface>
     */
    public function parts(): array;
}
