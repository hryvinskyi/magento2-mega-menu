<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * A to Z by the name a category is shown under, in the alphabet of the store view's language
 *
 * Case decides nothing and numbers are read by their value; names the alphabet does not tell apart keep the
 * catalogue's order.
 */
class NameOrder implements CategoryOrderInterface
{
    private const CODE = 'name';

    /**
     * @param StoreViewLocaleInterface $storeViews
     * @param NameCollationInterface $collation
     */
    public function __construct(
        private readonly StoreViewLocaleInterface $storeViews,
        private readonly NameCollationInterface $collation
    ) {
    }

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
        return (string)__('By name');
    }

    /**
     * @inheritDoc
     */
    public function sort(array $categories, array $titles, WriteContextInterface $context): array
    {
        $locale = $this->storeViews->localeOf($context->getStoreId());
        $nameOf = static fn (CategoryFactInterface $category): string
            => $titles[$category->getId()] ?? $category->getName();
        usort(
            $categories,
            fn (CategoryFactInterface $a, CategoryFactInterface $b): int
                => $this->collation->compare($nameOf($a), $nameOf($b), $locale)
        );

        return $categories;
    }
}
