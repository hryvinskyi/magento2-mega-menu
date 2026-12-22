<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The facts of one write, immutable
 *
 * A new instance holds nothing; its facts arrive through withData(), which answers a filled copy, so the category
 * of a tab — null outside a tab — never reaches a generated factory as a null compiled wiring would replace.
 */
class WriteContext implements WriteContextInterface
{
    /**
     * @var int
     */
    private int $storeId = 0;

    /**
     * @var string
     */
    private string $storeCode = '';

    /**
     * @var int
     */
    private int $websiteId = 0;

    /**
     * @var int|null
     */
    private ?int $tabCategoryId = null;

    /**
     * @var bool
     */
    private bool $emptyParts = false;

    /**
     * A copy holding these facts
     *
     * @param int $storeId
     * @param string $storeCode
     * @param int $websiteId
     * @param int|null $tabCategoryId the category of the tab being written; null outside a tab
     * @param bool $emptyParts whether a column without a block and a block with nothing to show are written too
     * @return self
     */
    public function withData(
        int $storeId,
        string $storeCode,
        int $websiteId,
        ?int $tabCategoryId,
        bool $emptyParts = false
    ): self {
        $copy = clone $this;
        $copy->storeId = $storeId;
        $copy->storeCode = $storeCode;
        $copy->websiteId = $websiteId;
        $copy->tabCategoryId = $tabCategoryId;
        $copy->emptyParts = $emptyParts;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getStoreCode(): string
    {
        return $this->storeCode;
    }

    /**
     * @inheritDoc
     */
    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    /**
     * @inheritDoc
     */
    public function getTabCategoryId(): ?int
    {
        return $this->tabCategoryId;
    }

    /**
     * @inheritDoc
     */
    public function keepsEmptyParts(): bool
    {
        return $this->emptyParts;
    }
}
