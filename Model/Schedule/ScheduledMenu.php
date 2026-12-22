<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Write\MenuBuilder;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\ScheduledMenuInterface;

class ScheduledMenu implements ScheduledMenuInterface
{
    public function __construct(
        private readonly LiveContentInterface $schedule,
        private readonly MenuBuilder $builder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function at(MenuInterface $menu, int $storeId, string $instant): ?array
    {
        $content = $this->schedule->contentAt($menu->getId(), $instant);
        if ($content === null) {
            return null;
        }

        return [
            'version' => $content['version'],
            'menu' => $this->builder->build($menu, $content['tree'], $content['design'], $storeId),
        ];
    }
}
