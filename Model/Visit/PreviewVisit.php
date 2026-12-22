<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;

/**
 * The visit a draft's render is shown as, immutable
 *
 * A new instance holds nothing; its values arrive through withVisit(), which answers a filled copy, so a generated
 * factory is never handed a page's identifier or a null.
 */
class PreviewVisit implements PreviewVisitInterface
{
    /**
     * @var int
     */
    private int $customerGroupId = 0;

    /**
     * @var string
     */
    private string $date = '';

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
     * @param int $customerGroupId
     * @param string $date the day in the store's calendar, `Y-m-d`
     * @param string $pageType a code the page types list; '' for no particular page
     * @param int|null $categoryId the category whose page the visit is of; null for none
     * @param string|null $cmsPage the identifier of the CMS page the visit is of; null for none
     * @return self
     */
    public function withVisit(
        int $customerGroupId,
        string $date,
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage
    ): self {
        $copy = clone $this;
        $copy->customerGroupId = $customerGroupId;
        $copy->date = $date;
        $copy->pageType = $pageType;
        $copy->categoryId = $categoryId;
        $copy->cmsPage = $cmsPage;

        return $copy;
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
