<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Submenu;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\LinksWriterInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryLink;
use Hryvinskyi\MegaMenu\Model\Write\ColumnWriter;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\SubmenuFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\TabFactoryInterface;

/**
 * Tabs: one for each active subcategory of the item's source (`src`) with something to buy in it or below it, in
 * the catalogue's order, each with its name, its link and the number of products its page lists
 *
 * Each tab holds the item's columns written with that category as the tab's category, so a block that reads "the
 * tab's category" reads it; their keys end in the tab's category so they stay unique. Tabs leave out empty
 * subcategories whatever the settings say.
 */
class TabsWriter implements SubmenuWriterInterface
{
    private const CODE = 'tabs';
    private const SOURCE = 'src';
    private const KIND = 'k';
    private const WIDTH = 'w';
    private const FULL = 'full';

    /**
     * @param ReferenceResolversInterface $links
     * @param WriteSession $session
     * @param EmptyCategory $empty
     * @param ListedNumber $listed
     * @param ColumnWriter $columns
     * @param WriteContextFactoryInterface $contexts
     * @param Keys $keys
     * @param CategoryLink $categoryLinks
     * @param SubmenuFactoryInterface $writtenSubmenus
     * @param TabFactoryInterface $writtenTabs
     */
    public function __construct(
        private readonly ReferenceResolversInterface $links,
        private readonly WriteSession $session,
        private readonly EmptyCategory $empty,
        private readonly ListedNumber $listed,
        private readonly ColumnWriter $columns,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly Keys $keys,
        private readonly CategoryLink $categoryLinks,
        private readonly SubmenuFactoryInterface $writtenSubmenus,
        private readonly TabFactoryInterface $writtenTabs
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
    public function write(
        PartInterface $item,
        WriteContextInterface $context,
        LinksWriterInterface $links
    ): ?WrittenSubmenuInterface {
        $source = $item->getValues()->child(self::SOURCE);
        $resolved = $this->links->resolverOf($source->text(self::KIND))->resolve($source, $context);
        $categoryId = $resolved->getCategoryId();
        if (!$resolved->isAvailable() || $categoryId === null) {
            return null;
        }
        $storeId = $context->getStoreId();
        $tabs = [];
        foreach ($this->session->childrenOf($storeId, $categoryId) as $category) {
            if (!$this->empty->isEmpty($storeId, $category->getId())) {
                $tabs[] = $this->tab($item, $category, $context);
            }
        }

        return $tabs === []
            ? null
            : $this->writtenSubmenus->tabs($tabs, $item->getValues()->text(self::WIDTH) === self::FULL);
    }

    /**
     * The tab of one subcategory
     *
     * @param PartInterface $item
     * @param CategoryFactInterface $category
     * @param WriteContextInterface $context
     * @return WrittenTabInterface
     */
    private function tab(
        PartInterface $item,
        CategoryFactInterface $category,
        WriteContextInterface $context
    ): WrittenTabInterface {
        $inTab = $this->contexts->context(
            $context->getStoreId(),
            $context->getStoreCode(),
            $context->getWebsiteId(),
            $category->getId(),
            $context->keepsEmptyParts()
        );

        return $this->writtenTabs->tab(
            $this->keys->of($item->getId(), $inTab),
            $item->getId(),
            $category->getName(),
            $this->categoryLinks->of($category),
            $this->listed->of($context->getStoreId(), $category->getId()),
            $this->columns->write($item->getChildren(), $inTab)
        );
    }
}
