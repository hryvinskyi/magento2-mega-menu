<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryEligibilityInterface;

/**
 * One category of the catalogue as one store view names it
 */
class CatalogueCategory implements CatalogueCategoryEligibilityInterface
{
    /**
     * @param int $id
     * @param int $parentId
     * @param int $level
     * @param string $name
     * @param bool $ownName
     * @param string $url
     * @param int $productCount
     * @param bool $active
     * @param bool $tabEligible
     * @param bool $included
     */
    public function __construct(
        private readonly int $id,
        private readonly int $parentId,
        private readonly int $level,
        private readonly string $name,
        private readonly bool $ownName,
        private readonly string $url,
        private readonly int $productCount,
        private readonly bool $active,
        private readonly bool $tabEligible,
        private readonly bool $included
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function getParentId(): int
    {
        return $this->parentId;
    }

    /**
     * @inheritDoc
     */
    public function getLevel(): int
    {
        return $this->level;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function hasOwnName(): bool
    {
        return $this->ownName;
    }

    /**
     * @inheritDoc
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * @inheritDoc
     */
    public function getProductCount(): int
    {
        return $this->productCount;
    }

    /**
     * @inheritDoc
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @inheritDoc
     */
    public function isTabEligible(): bool
    {
        return $this->tabEligible;
    }

    /**
     * @inheritDoc
     */
    public function isIncluded(): bool
    {
        return $this->included;
    }
}
