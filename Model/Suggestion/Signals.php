<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\CategoryAvailability\Api\CategoryAvailabilityInterface;
use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CatalogueCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchEvidence;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchTermsInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickReportInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;

/** Reads the clicks, the searches and the catalogue of the last thirty days */
class Signals implements SignalsInterface
{
    /** A term searched for less often than this could point at one person, and says little about a menu. */
    private const LEAST_SEARCHES = 5;

    /**
     * @param StoreClocksInterface $clocks
     * @param Context $context
     * @param ClickReportInterface $clicks
     * @param SearchTermsInterface $terms
     * @param SearchEvidence $searches
     * @param CatalogueCategoriesInterface $catalogue
     * @param CategoryAvailabilityInterface $availability
     * @param ListedNumber $listed
     * @param ShownCategoriesInterface $roots
     * @param ShopStoreViewsInterface $shop
     * @param StoreViewScopeInterface $views
     * @param StoreViewLocaleInterface $locales
     * @param DefaultStoreViewInterface $defaults
     * @param WrittenMenuLookupInterface $written
     * @param LeftOutLinksInterface $config
     * @param LastingItems $lasting
     */
    public function __construct(
        private readonly StoreClocksInterface $clocks,
        private readonly Context $context,
        private readonly ClickReportInterface $clicks,
        private readonly SearchTermsInterface $terms,
        private readonly SearchEvidence $searches,
        private readonly CatalogueCategoriesInterface $catalogue,
        private readonly CategoryAvailabilityInterface $availability,
        private readonly ListedNumber $listed,
        private readonly ShownCategoriesInterface $roots,
        private readonly ShopStoreViewsInterface $shop,
        private readonly StoreViewScopeInterface $views,
        private readonly StoreViewLocaleInterface $locales,
        private readonly DefaultStoreViewInterface $defaults,
        private readonly WrittenMenuLookupInterface $written,
        private readonly LeftOutLinksInterface $config,
        private readonly LastingItems $lasting
    ) {
    }

    /**
     * @inheritDoc
     */
    public function read(int $menuId, int $storeId): array
    {
        $today = $this->clocks->forStore($storeId)->now();
        [$from, $to] = $this->context->window($today);
        $hits = [];
        $destinations = [];
        foreach ($this->written->writtenMenuOf($menuId, $storeId)?->getEntries() ?? [] as $entry) {
            $hits[$entry->getKey()] = 0;
        }
        foreach ($this->clicks->daily($menuId, [$storeId], $from, $to) as $row) {
            $destinations[$row['link']] = ($destinations[$row['link']] ?? 0) + $row['clicks'];
            $hits[$row['top']] = ($hits[$row['top']] ?? 0) + $row['clicks'];
        }
        $root = $this->roots->rootOf($storeId);
        $shown = [$root => true];
        $active = [];
        foreach ($this->catalogue->every($storeId) as $category) {
            if ($category->isActive() && isset($shown[$category->getParentId()])) {
                $active[$category->getId()] = $category;
                $shown[$category->getId()] = true;
            }
        }
        $counts = $this->availability->forCategories($storeId, array_keys($active));
        $hideEmpty = $this->config->leavesOutEmpty();
        $categories = [];
        foreach ($active as $id => $category) {
            $categories[$id] = ['id' => $id, 'parent' => $category->getParentId(), 'name' => $category->getName(),
                'hidden' => $hideEmpty && (!isset($counts[$id]) || !$counts[$id]->hasStockInBranch()),
                'products' => isset($counts[$id]) ? $this->listed->in($counts[$id]) : 0];
        }
        $locale = $this->locales->localeOf($storeId);
        $searched = $this->searches->of(
            $this->terms->frequent($storeId, $from, $to, self::LEAST_SEARCHES),
            array_column(array_filter($categories, static fn (array $row): bool => !$row['hidden']), 'name', 'id'),
            $locale
        );
        $languages = [];
        foreach ($this->shop->all() as $view) {
            $languages[$this->views->codeOf($view)] = $this->locales->localeOf($view);
        }

        return [
            'from' => $from, 'to' => $to, 'hits' => $hits, 'root' => $root,
            'lasting' => $this->lasting->since($menuId, $today->modify($from)->setTime(0, 0)),
            'categories' => array_values(array_map(
                static fn (array $category): array => $category
                    + ($searched['categories'][$category['id']] ?? ['term' => '', 'searches' => 0, 'origins' => []]),
                $categories
            )),
            'destinations' => $destinations, 'terms' => $searched['terms'],
            'read' => $this->terms->totals($storeId, $from, $to), 'languages' => $languages,
            'code' => $this->views->codeOf($storeId), 'locale' => $locale,
            'defaultLocale' => $this->locales->localeOf($this->defaults->defaultStoreId()),
        ];
    }
}
