<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit\Factory;

use Hryvinskyi\MegaMenu\Model\Visit\PreviewVisitFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewVisitFactoryInterface;

/**
 * Delegates to the generated factory of the visit a draft's render is shown as
 *
 * The visit is created empty and filled afterwards, so the generated factory is never handed a page's identifier or
 * a null as a constructor argument.
 */
class PreviewVisitFactoryAdapter implements PreviewVisitFactoryInterface
{
    /**
     * @param PreviewVisitFactory $visits
     */
    public function __construct(private readonly PreviewVisitFactory $visits)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $customerGroupId,
        string $date,
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage
    ): PreviewVisitInterface {
        return $this->visits->create()->withVisit($customerGroupId, $date, $pageType, $categoryId, $cmsPage);
    }
}
