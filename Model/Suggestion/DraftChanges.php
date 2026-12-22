<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;

/**
 * The review writer only creates undated campaigns. None starts or ends a live version.
 * Other campaign writers retain their usual switch notifications.
 */
class DraftChanges extends LiveChanges
{
    /**
     * @inheritDoc
     */
    public function announce(int $menuId, string $reason, array $storeIds): void
    {
        if ($reason !== MenuWritingInterface::SWITCHED || $storeIds !== []) {
            parent::announce($menuId, $reason, $storeIds);
        }
    }
}
