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
 * The category whose page is viewed, by its id; only that category, not the ones above it
 *
 * Not given for a visit of no particular page, so a condition about it is passed over there; on any page that is
 * not a category's it is given and empty, so "is one of" fails there.
 */
class CategoryPageFact implements VisitFactInterface
{
    public const CODE = 'category_page';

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
        return (string)__('Category page');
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
        $categoryId = $visit->getCategoryId();

        return $categoryId === null ? [] : [(string)$categoryId];
    }
}
