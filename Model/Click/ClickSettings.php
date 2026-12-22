<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class ClickSettings implements ClickSettingsInterface
{
    public const ENABLED = self::PATH . 'enabled';

    private const PATH = 'hryvinskyi_mega_menu/clicks/';

    /**
     * @param ScopeConfigInterface $config
     */
    public function __construct(private readonly ScopeConfigInterface $config)
    {
    }

    /**
     * @inheritDoc
     */
    public function enabled(int $storeId): bool
    {
        return $this->config->isSetFlag(self::ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function consentRequired(int $storeId): bool
    {
        return $this->config->isSetFlag(self::PATH . 'consent', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function sendToLayer(int $storeId): bool
    {
        return $this->config->isSetFlag(self::PATH . 'data_layer', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Read the global retention period in months, with zero meaning unlimited.
     *
     * @return int
     */
    public function keepMonths(): int
    {
        return match ($this->config->getValue(self::PATH . 'keep_months')) {
            '0', 0 => 0,
            '13', 13 => 13,
            default => 25,
        };
    }
}
