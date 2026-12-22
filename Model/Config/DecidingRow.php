<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Config;

use Magento\Config\Model\Config\Reader\Source\Deployed\SettingChecker;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\StoreRepositoryInterface;
use Magento\Store\Api\WebsiteRepositoryInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The stored value that decides a setting for a store view: its own, else its website's, else the default one.
 */
class DecidingRow
{
    /**
     * @param StoreRepositoryInterface $stores
     * @param WebsiteRepositoryInterface $websites
     * @param SettingChecker $locks
     * @param SettingRowsInterface $rows
     */
    public function __construct(
        private readonly StoreRepositoryInterface $stores,
        private readonly WebsiteRepositoryInterface $websites,
        private readonly SettingChecker $locks,
        private readonly SettingRowsInterface $rows
    ) {
    }

    /**
     * Find when the deciding value was last written.
     *
     * @param string $path
     * @param int $storeId
     * @return string|null In UTC, Y-m-d H:i:s; null when no value is stored, or when a file or the environment fixes
     *     the value in a scope before one is found
     */
    public function writtenAt(string $path, int $storeId): ?string
    {
        try {
            $store = $this->stores->getById($storeId);
            $website = $this->websites->getById((int)$store->getWebsiteId());
        } catch (NoSuchEntityException) {
            return null;
        }
        $scopes = [
            [ScopeInterface::SCOPE_STORES, $storeId, $store->getCode()],
            [ScopeInterface::SCOPE_WEBSITES, (int)$website->getId(), $website->getCode()],
            [ScopeConfigInterface::SCOPE_TYPE_DEFAULT, 0, null],
        ];
        foreach ($scopes as [$scope, $id, $code]) {
            if ($this->locks->isReadOnly($path, $scope, $code)) {
                return null;
            }
            $at = $this->rows->writtenAt($path, $scope, $id);
            if ($at !== null) {
                return $at;
            }
        }

        return null;
    }
}
