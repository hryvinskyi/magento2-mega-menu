<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\LinkFactoryInterface;

/**
 * The link to a category's page that the catalogue names, as a reference to the category would lead
 */
class CategoryLink
{
    /**
     * @param LinkFactoryInterface $written
     */
    public function __construct(private readonly LinkFactoryInterface $written)
    {
    }

    /**
     * The link to the category's page, marked with the category it leads to
     *
     * @param CategoryFactInterface $category
     * @return WrittenLinkInterface
     */
    public function of(CategoryFactInterface $category): WrittenLinkInterface
    {
        return $this->written->link(
            $category->getUrl(),
            false,
            WrittenLinkInterface::TARGET_CATEGORY . $category->getId()
        );
    }
}
