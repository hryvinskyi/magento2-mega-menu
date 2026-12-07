<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoggingInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\VersionKeepingInterface;

/**
 * The module's settings as a test sets them; each starts at the value the module ships with
 */
class MegaMenuConfigFake implements
    MenuSwitchInterface,
    MenuScriptInterface,
    MenuLoadingInterface,
    LeftOutLinksInterface,
    VersionKeepingInterface,
    MenuLoggingInterface
{
    /**
     * @var bool
     */
    public bool $respectsIncludeInMenu = true;

    /**
     * @var bool
     */
    public bool $leavesOutUnavailable = true;

    /**
     * @var bool
     */
    public bool $leavesOutEmpty = true;

    public function isEnabled(int $storeId): bool
    {
        return true;
    }

    public function getAdapter(int $storeId): string
    {
        return 'auto';
    }

    public function respectsIncludeInMenu(): bool
    {
        return $this->respectsIncludeInMenu;
    }

    public function leavesOutUnavailable(): bool
    {
        return $this->leavesOutUnavailable;
    }

    public function leavesOutEmpty(): bool
    {
        return $this->leavesOutEmpty;
    }

    public function getPictures(int $storeId): string
    {
        return 'open';
    }

    public function getSubmenus(int $storeId): string
    {
        return 'page';
    }

    public function getHoverDelay(int $storeId): int
    {
        return 150;
    }

    public function getKeptVersions(): int
    {
        return 25;
    }

    public function isLogEnabled(): bool
    {
        return false;
    }
}
