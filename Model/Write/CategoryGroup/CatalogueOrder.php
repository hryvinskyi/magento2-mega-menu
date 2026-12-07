<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The catalogue's own order of the categories
 */
class CatalogueOrder implements CategoryOrderInterface
{
    private const CODE = 'pos';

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
        return (string)__('The order of the catalogue');
    }

    /**
     * @inheritDoc
     */
    public function sort(array $categories, array $titles, WriteContextInterface $context): array
    {
        return $categories;
    }
}
