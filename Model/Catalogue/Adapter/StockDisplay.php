<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Magento\CatalogInventory\Api\StockConfigurationInterface;

/**
 * Reads the shop's setting "Display Out of Stock Products"
 */
class StockDisplay implements StockDisplayInterface
{
    /**
     * @param StockConfigurationInterface $configuration
     */
    public function __construct(private readonly StockConfigurationInterface $configuration)
    {
    }

    /**
     * @inheritDoc
     */
    public function hidesOutOfStock(): bool
    {
        return !$this->configuration->isShowOutOfStock();
    }
}
