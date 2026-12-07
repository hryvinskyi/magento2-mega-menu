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
 * A moment at which what is live of a menu changes, and the version that takes over or hands back then
 */
class ScheduledSwitch implements SwitchInterface
{
    /**
     * @param int $menuId
     * @param string $at The instant, in UTC
     * @param VersionInterface $version
     * @param bool $start True when the version takes over, false when it hands back
     */
    public function __construct(
        private readonly int $menuId,
        private readonly string $at,
        private readonly VersionInterface $version,
        private readonly bool $start
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getMenuId(): int
    {
        return $this->menuId;
    }

    /**
     * @inheritDoc
     */
    public function getAt(): string
    {
        return $this->at;
    }

    /**
     * @inheritDoc
     */
    public function getVersion(): VersionInterface
    {
        return $this->version;
    }

    /**
     * @inheritDoc
     */
    public function isStart(): bool
    {
        return $this->start;
    }
}
