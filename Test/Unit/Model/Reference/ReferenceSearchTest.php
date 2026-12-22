<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageFact;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceSearch;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PageReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture as K;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SearchFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The search over everything a menu can link to: it asks the kinds of reference that can search and answers one
 * page of what they found
 *
 * The shop of these tests has three things whose name holds "bag": the categories "Bags" (12, under "Women") and
 * "Bags of ours" (14, under "Men"), and the page `bags-and-more` titled "Bags and more". The category "Last season
 * bags" is switched off and the page `contact` is titled otherwise, so neither is ever found. Four of the shop's six
 * kinds of reference — an address, no link, the top of the catalogue and the tab's own category — name nothing a
 * search could look for.
 */
class ReferenceSearchTest extends TestCase
{
    private const STORE_VIEW = 3;
    private const PER_PAGE = 2;
    private const WORDS = 'bag';

    /** The category "Bags", which stands under "Women" */
    private const BAGS = [
        'kind' => 'cat',
        'label' => 'A category',
        'reference' => ['k' => 'cat', 'id' => 12],
        'name' => 'Bags',
        'path' => 'Women',
    ];

    /** The category "Bags of ours", which stands under "Men" */
    private const BAGS_OF_OURS = [
        'kind' => 'cat',
        'label' => 'A category',
        'reference' => ['k' => 'cat', 'id' => 14],
        'name' => 'Bags of ours',
        'path' => 'Men',
    ];

    /** The CMS page "Bags and more" */
    private const BAGS_AND_MORE = [
        'kind' => 'cms',
        'label' => 'A page of the shop',
        'reference' => ['k' => 'cms', 'id' => 'bags-and-more'],
        'name' => 'Bags and more',
        'path' => 'bags-and-more',
    ];

    /**
     * @return array<string, array{int, list<array<string, mixed>>, bool}>
     */
    public static function pagesOfMatches(): array
    {
        return [
            'the first page holds as many as fit, and says more follow' => [
                1,
                [self::BAGS, self::BAGS_OF_OURS],
                true,
            ],
            'the last page holds what is left of them, and says no more follow' => [
                2,
                [self::BAGS_AND_MORE],
                false,
            ],
        ];
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function nonsense(): array
    {
        return [
            'a page before the first one' => [0, self::PER_PAGE],
            'a page holding nothing at all' => [1, 0],
        ];
    }

    public function testEveryKindThatCanSearchIsAskedAndTheKindsThatCannotArePassedOver(): void
    {
        $search = $this->search();

        $found = $search->find(self::WORDS, self::STORE_VIEW, 1, 10);

        self::assertSame(
            [self::BAGS, self::BAGS_OF_OURS, self::BAGS_AND_MORE],
            array_map(fn (ReferenceMatchInterface $match): array => $this->written($match), $found->getMatches())
        );
        self::assertFalse($found->hasMore());
    }

    /**
     * @param int $page
     * @param list<array<string, mixed>> $matches
     * @param bool $more
     * @return void
     */
    #[DataProvider('pagesOfMatches')]
    public function testOnePageOfTheMatchesIsAnsweredWithWhetherMoreFollow(
        int $page,
        array $matches,
        bool $more
    ): void {
        $search = $this->search();

        $found = $search->find(self::WORDS, self::STORE_VIEW, $page, self::PER_PAGE);

        self::assertSame(
            $matches,
            array_map(fn (ReferenceMatchInterface $match): array => $this->written($match), $found->getMatches())
        );
        self::assertSame($more, $found->hasMore());
    }

    public function testASearchForNothingAsksTheShopNothingAndFindsNothing(): void
    {
        $categories = $this->categories();
        $pages = $this->cmsPages();
        $search = $this->search($categories, $pages);

        $found = $search->find('   ', self::STORE_VIEW, 1, self::PER_PAGE);

        self::assertSame([], $found->getMatches());
        self::assertFalse($found->hasMore());
        self::assertSame([[], []], [$categories->searchesAsked, $pages->searchesAsked]);
    }

    #[DataProvider('nonsense')]
    public function testAPageNoListOfMatchesCouldHaveIsRefused(int $page, int $perPage): void
    {
        $search = $this->search();

        $this->expectException(\InvalidArgumentException::class);

        $search->find(self::WORDS, self::STORE_VIEW, $page, $perPage);
    }

    /**
     * The search over the shop of these tests
     *
     * @param CategoryReaderFake|null $categories
     * @param PageReaderFake|null $pages
     * @return ReferenceSearch
     */
    private function search(?CategoryReaderFake $categories = null, ?PageReaderFake $pages = null): ReferenceSearch
    {
        return new ReferenceSearch(
            K::kinds($categories ?? $this->categories(), $pages ?? $this->cmsPages()),
            new SearchFactoryFake()
        );
    }

    /**
     * The categories of the shop of these tests, with the two they stand under
     *
     * @return CategoryReaderFake
     */
    private function categories(): CategoryReaderFake
    {
        return new CategoryReaderFake([
            new CategoryFact(3, 2, 'Women', K::BASE . 'women.html', true, true, ''),
            new CategoryFact(4, 2, 'Men', K::BASE . 'men.html', true, true, ''),
            new CategoryFact(12, 3, 'Bags', K::BASE . 'women/bags.html', true, true, ''),
            new CategoryFact(14, 4, 'Bags of ours', K::BASE . 'men/bags.html', true, true, ''),
            new CategoryFact(13, 3, 'Last season bags', K::BASE . 'last-season.html', false, true, ''),
        ]);
    }

    /**
     * The CMS pages of the shop of these tests
     *
     * @return PageReaderFake
     */
    private function cmsPages(): PageReaderFake
    {
        return new PageReaderFake([
            new PageFact('bags-and-more', 'Bags and more', K::BASE . 'bags-and-more', true),
            new PageFact('contact', 'Contact us', K::BASE . 'contact', true),
        ]);
    }

    /**
     * What a match says about the thing it found
     *
     * @param ReferenceMatchInterface $match
     * @return array<string, mixed>
     */
    private function written(ReferenceMatchInterface $match): array
    {
        return [
            'kind' => $match->getKind(),
            'label' => $match->getLabel(),
            'reference' => $match->getReference(),
            'name' => $match->getName(),
            'path' => $match->getPath(),
        ];
    }
}
