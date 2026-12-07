<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenuApi\Api\Data\SwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Creates the switches of the schedule
 */
interface SwitchFactoryInterface
{
    /**
     * Create a switch
     *
     * @param int $menuId
     * @param string $at The instant, in UTC
     * @param VersionInterface $version The version that takes over or hands back
     * @param bool $start True when it takes over
     * @return SwitchInterface
     */
    public function create(int $menuId, string $at, VersionInterface $version, bool $start): SwitchInterface;
}
