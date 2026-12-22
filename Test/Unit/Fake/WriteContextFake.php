<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The facts of one write, as a test sets them
 */
class WriteContextFake implements WriteContextInterface
{
    public function __construct(
        private readonly int $storeId = 1,
        private readonly ?int $tabCategoryId = null,
        private readonly string $storeCode = 'default',
        private readonly int $websiteId = 1
    ) {
    }

    public function getStoreId(): int
    {
        return $this->storeId;
    }

    public function getStoreCode(): string
    {
        return $this->storeCode;
    }

    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    public function getTabCategoryId(): ?int
    {
        return $this->tabCategoryId;
    }

    public function keepsEmptyParts(): bool
    {
        return false;
    }
}
