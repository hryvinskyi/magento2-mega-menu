<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit\Fact;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactInterface;

/**
 * The type of the page viewed, by the code the page types know
 *
 * Not given for a visit of no particular page, so a condition about it is passed over there; on a page that is
 * none of the known types it is given and empty.
 */
class PageTypeFact implements VisitFactInterface
{
    public const CODE = 'page_type';

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__('Page type');
    }

    /**
     * @inheritDoc
     */
    public function isAboutPage(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getOperators(): array
    {
        return ['==', '!=', '()', '!()'];
    }

    /**
     * @inheritDoc
     */
    public function valuesFor(VisitInterface $visit): ?array
    {
        if (!$visit->hasPage()) {
            return null;
        }
        $pageType = $visit->getPageType();

        return $pageType === '' ? [] : [$pageType];
    }
}
