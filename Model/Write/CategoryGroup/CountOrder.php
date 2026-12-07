<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Most products first, by the number of products each category's page lists
 */
class CountOrder implements CategoryOrderInterface
{
    private const CODE = 'count';

    /**
     * @param ListedNumber $listed
     */
    public function __construct(private readonly ListedNumber $listed)
    {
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
        return (string)__('Most products first');
    }

    /**
     * @inheritDoc
     */
    public function sort(array $categories, array $titles, WriteContextInterface $context): array
    {
        $counts = [];
        foreach ($categories as $category) {
            $counts[$category->getId()] = $this->listed->of($context->getStoreId(), $category->getId());
        }
        usort(
            $categories,
            static fn (CategoryFactInterface $a, CategoryFactInterface $b): int
                => $counts[$b->getId()] <=> $counts[$a->getId()]
        );

        return $categories;
    }
}
