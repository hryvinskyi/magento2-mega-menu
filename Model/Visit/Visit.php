<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;

/**
 * What the server knows of a page view, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy, so a generated
 * factory is never handed a page's identifier or a null.
 */
class Visit implements VisitInterface
{
    /**
     * @var int
     */
    private int $storeId = 0;

    /**
     * @var int
     */
    private int $customerGroupId = 0;

    /**
     * @var string
     */
    private string $date = '';

    /**
     * @var bool
     */
    private bool $page = false;

    /**
     * @var string
     */
    private string $pageType = '';

    /**
     * @var int|null
     */
    private ?int $categoryId = null;

    /**
     * @var string|null
     */
    private ?string $cmsPage = null;

    /**
     * A copy holding these values
     *
     * @param int $storeId
     * @param int $customerGroupId
     * @param string $date the store's calendar day, `Y-m-d`
     * @param bool $page whether the visit is of a particular page
     * @param string $pageType a code the page types know; '' when it is none of them, or there is no page
     * @param int|null $categoryId the category whose page is viewed; null on any other page
     * @param string|null $cmsPage the identifier of the CMS page viewed; null on any other page
     * @return self
     */
    public function withData(
        int $storeId,
        int $customerGroupId,
        string $date,
        bool $page,
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage
    ): self {
        $copy = clone $this;
        $copy->storeId = $storeId;
        $copy->customerGroupId = $customerGroupId;
        $copy->date = $date;
        $copy->page = $page;
        $copy->pageType = $pageType;
        $copy->categoryId = $categoryId;
        $copy->cmsPage = $cmsPage;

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
    public function getCustomerGroupId(): int
    {
        return $this->customerGroupId;
    }

    /**
     * @inheritDoc
     */
    public function getDate(): string
    {
        return $this->date;
    }

    /**
     * @inheritDoc
     */
    public function hasPage(): bool
    {
        return $this->page;
    }

    /**
     * @inheritDoc
     */
    public function getPageType(): string
    {
        return $this->pageType;
    }

    /**
     * @inheritDoc
     */
    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }

    /**
     * @inheritDoc
     */
    public function getCmsPage(): ?string
    {
        return $this->cmsPage;
    }
}
