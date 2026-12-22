<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenu\Model\Catalogue\CatalogueCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CataloguePagesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\LeftOutCategories;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueCategoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\CatalogueInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\CatalogueListInterface;

/**
 * Lists a store view's categories and CMS pages the way the storefront names them: the names, the addresses and the
 * numbers of products come from the readers a menu is written with
 *
 * The categories are read level by level and listed as a tree is read: each one followed by those below it, at its
 * depth below the store view's root category. A category that stands under none of the categories read is outside
 * the store view's tree and is not listed.
 */
class CatalogueList implements CatalogueListInterface
{
    /**
     * @param CatalogueCategoriesInterface $categories
     * @param CataloguePagesInterface $pages
     * @param WriteSession $session
     * @param ListedNumber $listed
     * @param CatalogueFactoryInterface $catalogue
     * @param EmptyCategory $empty
     * @param LeftOutCategories $groups
     */
    public function __construct(
        private readonly CatalogueCategoriesInterface $categories,
        private readonly CataloguePagesInterface $pages,
        private readonly WriteSession $session,
        private readonly ListedNumber $listed,
        private readonly CatalogueFactoryInterface $catalogue,
        private readonly EmptyCategory $empty,
        private readonly LeftOutCategories $groups
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $storeId): CatalogueInterface
    {
        $below = [];
        $ids = [];
        foreach ($this->categories->every($storeId) as $category) {
            $below[$category->getParentId()][] = $category;
            $ids[] = $category->getId();
        }
        $ownNamed = array_fill_keys($this->categories->ownNamed($storeId), true);
        $this->session->startCatalogue($storeId, $ids);

        return $this->catalogue->catalogue(
            $this->listed($storeId, $this->categories->rootOf($storeId), 1, $below, $ownNamed),
            $this->pages->every($storeId)
        );
    }

    /**
     * The categories below one category, each followed by those below it
     *
     * @param int $storeId
     * @param int $parentId
     * @param int $level the depth of the categories right below the parent
     * @param array<int,list<CategoryFactInterface>> $below parent ID → the categories right below it, in order
     * @param array<int,true> $ownNamed IDs of the categories the store view names itself
     * @return list<CatalogueCategoryInterface>
     */
    private function listed(int $storeId, int $parentId, int $level, array $below, array $ownNamed): array
    {
        $listed = [];
        foreach ($below[$parentId] ?? [] as $category) {
            $id = $category->getId();
            $listed[] = $this->catalogue->category(
                $id,
                $parentId,
                $level,
                $category->getName(),
                isset($ownNamed[$id]),
                $category->getUrl(),
                $this->listed->of($storeId, $id),
                $category->isActive(),
                $this->session->category($storeId, $id) !== null && !$this->empty->isEmpty($storeId, $id),
                $this->groups->isIncluded($category)
            );
            array_push($listed, ...$this->listed($storeId, $id, $level + 1, $below, $ownNamed));
        }

        return $listed;
    }
}
