<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingOutlookInterface;

/**
 * Reads what publishing a menu would do to the headers of the shop's store views
 *
 * It asks the same handover that publishing itself asks, with the menu taken as live, so what a screen says before
 * it publishes and what publishing then does cannot drift apart. Nothing is written and no version is read: the
 * answer follows from where the menu is placed and which store views it serves.
 */
class PublishingOutlook implements PublishingOutlookInterface
{
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly HeaderHandover $handover
    ) {
    }

    /**
     * @inheritDoc
     */
    public function headersTakenBy(int $menuId): array
    {
        $menu = $this->menus->get($menuId);

        return $this->handover->taken($menu->getPlace(), $menu->getStoreIds(), true);
    }
}
