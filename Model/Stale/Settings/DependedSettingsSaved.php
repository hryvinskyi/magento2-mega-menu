<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Stale\Settings;

use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;

/**
 * Marks the written menus stale when a section they are written from changed a value: whether out-of-stock products
 * are shown decides counts and the values of filter links, the categories' address suffix and the base addresses
 * decide every link
 */
class DependedSettingsSaved implements SettingsSavedInterface
{
    /**
     * @param StaleMarksInterface $marks
     */
    public function __construct(private readonly StaleMarksInterface $marks)
    {
    }

    /**
     * @inheritDoc
     */
    public function saved(?int $websiteId, ?int $storeId, ?array $changedPaths): void
    {
        if ($changedPaths !== []) {
            $this->marks->mark(MenuWritingInterface::SETTINGS);
        }
    }
}
