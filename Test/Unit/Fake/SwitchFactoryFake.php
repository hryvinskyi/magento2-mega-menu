<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Schedule\ScheduledSwitch;
use Hryvinskyi\MegaMenu\Model\Schedule\SwitchFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\SwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Creates switches without the container
 */
class SwitchFactoryFake implements SwitchFactoryInterface
{
    /**
     * @inheritDoc
     */
    public function create(int $menuId, string $at, VersionInterface $version, bool $start): SwitchInterface
    {
        return new ScheduledSwitch($menuId, $at, $version, $start);
    }
}
