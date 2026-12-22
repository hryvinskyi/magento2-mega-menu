<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Config;

/**
 * The configuration values an admin has stored, by scope.
 */
interface SettingRowsInterface
{
    /**
     * Find when the stored value of a setting was last written in one scope.
     *
     * @param string $path
     * @param string $scope default, websites or stores
     * @param int $scopeId
     * @return string|null In UTC, Y-m-d H:i:s; null when the scope stores no value
     */
    public function writtenAt(string $path, string $scope, int $scopeId): ?string;
}
