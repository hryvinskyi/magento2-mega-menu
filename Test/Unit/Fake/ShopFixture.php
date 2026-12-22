<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\CategoryTree;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\LinkedCategories;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\MissingCategory;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartPlaces;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartTitles;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\QuietItem;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\SearchedElsewhere;
use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * What the shop's numbers speak for, with the kinds of change the container registers
 *
 * @phpstan-import-type Category from SignalsInterface
 * @phpstan-import-type Pending from Candidates
 */
class ShopFixture
{
    public static function shop(): Shop
    {
        $categories = new CategoryTree();
        $linked = new LinkedCategories();
        $titles = new PartTitles(new ShownTitle());
        $places = new PartPlaces();

        return new Shop([
            'searched_elsewhere' => new SearchedElsewhere($categories, $linked, $titles, $places),
            'missing_category' => new MissingCategory($categories, $linked, $titles, $places),
            'quiet_item' => new QuietItem($titles),
        ]);
    }

    /**
     * @param TreeInterface $tree
     * @param list<Category> $categories
     * @param array<int|string,int> $hits
     * @param (callable(string,int,int):bool)|null $eligible
     * @return list<Pending>
     */
    public static function propose(
        TreeInterface $tree,
        array $categories,
        array $hits = [],
        ?callable $eligible = null
    ): array {
        return self::shop()->propose(
            $tree,
            EvidenceFixture::of($categories, $hits),
            $eligible ?? static fn (): bool => true
        );
    }
}
