<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Config;

use Hryvinskyi\MegaMenuApi\Api\Config\AddressCheckingInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoadingInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoggingInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\VersionKeepingInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Reads the shop's mega menu settings, each in the scope it is set in
 *
 * Whether the menu is on is set per website, and read for a store view, which takes its website's value; the script
 * adapter and how submenus, pictures and the hover delay behave are set per store view; the rest is set for the
 * whole shop. A hover delay outside what the script accepts is brought back into its range.
 */
class MegaMenuConfig implements
    MenuSwitchInterface,
    MenuScriptInterface,
    MenuLoadingInterface,
    LeftOutLinksInterface,
    VersionKeepingInterface,
    MenuLoggingInterface,
    AddressCheckingInterface
{
    /**
     * The setting's value that leaves something out of the menu
     */
    private const HIDE = 'hide';

    private const HOVER_DELAY_MIN = 0;
    private const HOVER_DELAY_MAX = 1000;

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(int $storeId): bool
    {
        return $this->isOn($this->scopeConfig->getValue(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId));
    }

    /**
     * @inheritDoc
     */
    public function getAdapter(int $storeId): string
    {
        return $this->text(self::XML_PATH_ADAPTER, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function respectsIncludeInMenu(): bool
    {
        return $this->isOn($this->scopeConfig->getValue(self::XML_PATH_INCLUDE_IN_MENU));
    }

    /**
     * @inheritDoc
     */
    public function leavesOutUnavailable(): bool
    {
        return $this->text(self::XML_PATH_UNAVAILABLE) === self::HIDE;
    }

    /**
     * @inheritDoc
     */
    public function leavesOutEmpty(): bool
    {
        return $this->text(self::XML_PATH_EMPTY) === self::HIDE;
    }

    /**
     * @inheritDoc
     */
    public function getPictures(int $storeId): string
    {
        return $this->text(self::XML_PATH_PICTURES, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getSubmenus(int $storeId): string
    {
        return $this->text(self::XML_PATH_SUBMENUS, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getHoverDelay(int $storeId): int
    {
        $delay = (int)$this->text(self::XML_PATH_HOVER_DELAY, ScopeInterface::SCOPE_STORE, $storeId);

        return max(self::HOVER_DELAY_MIN, min(self::HOVER_DELAY_MAX, $delay));
    }

    /**
     * @inheritDoc
     */
    public function getKeptVersions(): int
    {
        return max(0, (int)$this->text(self::XML_PATH_KEEP_VERSIONS));
    }

    /**
     * @inheritDoc
     */
    public function isLogEnabled(): bool
    {
        return $this->isOn($this->scopeConfig->getValue(self::XML_PATH_LOG));
    }

    /**
     * @inheritDoc
     */
    public function checksAddresses(): bool
    {
        return $this->isOn($this->scopeConfig->getValue(self::XML_PATH_ADDRESS_CHECK));
    }

    /**
     * A setting read as text
     *
     * @param string $path
     * @param string $scope
     * @param int|null $scopeId
     * @return string
     */
    private function text(
        string $path,
        string $scope = ScopeConfigInterface::SCOPE_TYPE_DEFAULT,
        ?int $scopeId = null
    ): string {
        $value = $this->scopeConfig->getValue($path, $scope, $scopeId);

        return is_scalar($value) ? trim((string)$value) : '';
    }

    /**
     * Whether a yes/no setting is yes
     *
     * @param mixed $value
     * @return bool
     */
    private function isOn(mixed $value): bool
    {
        return is_scalar($value) && (bool)$value;
    }
}
