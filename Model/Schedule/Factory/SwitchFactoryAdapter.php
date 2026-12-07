<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule\Factory;

use Hryvinskyi\MegaMenu\Model\Schedule\ScheduledSwitchFactory;
use Hryvinskyi\MegaMenu\Model\Schedule\SwitchFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\SwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Delegates to the generated factory of switches
 *
 * A switch receives scalars and a version object only, which the generated factory passes through as they are.
 */
class SwitchFactoryAdapter implements SwitchFactoryInterface
{
    /**
     * @param ScheduledSwitchFactory $switches
     */
    public function __construct(private readonly ScheduledSwitchFactory $switches)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(int $menuId, string $at, VersionInterface $version, bool $start): SwitchInterface
    {
        return $this->switches->create([
            'menuId' => $menuId,
            'at' => $at,
            'version' => $version,
            'start' => $start,
        ]);
    }
}
