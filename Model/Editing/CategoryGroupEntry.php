<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LeftOutReason;

/**
 * One subcategory a category group considers, read for one store view
 */
class CategoryGroupEntry implements CategoryGroupEntryInterface
{
    /**
     * @param int $categoryId
     * @param string $title the title the menu prints for it
     * @param string $ownTitle the title typed for it in this group, empty when it has none
     * @param string $badge
     * @param LeftOutReason|null $leftOutBy null for a subcategory the menu prints
     */
    public function __construct(
        private readonly int $categoryId,
        private readonly string $title,
        private readonly string $ownTitle,
        private readonly string $badge,
        private readonly ?LeftOutReason $leftOutBy = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCategoryId(): int
    {
        return $this->categoryId;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getOwnTitle(): string
    {
        return $this->ownTitle;
    }

    /**
     * @inheritDoc
     */
    public function getBadge(): string
    {
        return $this->badge;
    }

    /**
     * @inheritDoc
     */
    public function getLeftOutBy(): ?LeftOutReason
    {
        return $this->leftOutBy;
    }
}
