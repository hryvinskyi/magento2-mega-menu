<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Stale\Settings;

/**
 * What the written menus do when a section of the configuration was saved
 */
interface SettingsSavedInterface
{
    /**
     * React to a saved section of the configuration
     *
     * @param int|null $websiteId The website the section was saved for; null for the default scope or a store view
     * @param int|null $storeId The store view the section was saved for; null for the default scope or a website
     * @param list<string>|null $changedPaths The paths whose value changed; null when the save did not say
     * @return void
     */
    public function saved(?int $websiteId, ?int $storeId, ?array $changedPaths): void;
}
