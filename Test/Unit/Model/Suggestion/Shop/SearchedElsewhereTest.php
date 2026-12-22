<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\CategoryTree;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\LinkedCategories;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartPlaces;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartTitles;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\SearchedElsewhere;
use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @phpstan-import-type Category from SignalsInterface */
class SearchedElsewhereTest extends TestCase
{
    private const STRAPS = 21;

    public function testACategorySearchedForFromAnotherBranchGetsAPlaceInItsPanel(): void
    {
        $tree = $this->tree();
        $rows = $this->shop()->propose($tree, EvidenceFixture::of($this->categories()), static fn (): bool => true);
        self::assertCount(1, $rows);
        self::assertSame(['panel', 184], [$rows[0]['reasonKey'], $rows[0]['value']]);
        self::assertSame([
            'texts' => [
                'term' => 'strap', 'category' => 'Straps', 'item' => 'Bags', 'home' => 'Accessories',
                'path' => 'Accessories › Straps', 'heading' => 'Looking after it',
            ],
            'numbers' => ['category' => self::STRAPS, 'share' => 71, 'distance' => 3, 'column' => 2],
            'lists' => [],
        ], $rows[0]['facts']);
        $changed = (new Candidates(TreeFixture::parser(), TreeFixture::changes()))->apply($tree, $rows, 'en', null);
        $links = $changed->find('care')?->getChildren() ?? [];
        self::assertSame([31, self::STRAPS], array_map(
            static fn ($link): int => $link->getValues()->child('link')->number('id'),
            $links
        ));
    }

    /** @return array<string,array{array<string,mixed>,bool}> */
    public static function straps(): array
    {
        return [
            'searched for often enough' => [['searches' => 20, 'origins' => [11 => 20]], true],
            'one search short' => [['searches' => 19, 'origins' => [11 => 19]], false],
            'a share that is just large enough' => [['searches' => 100, 'origins' => [0 => 70, 11 => 30]], true],
            'a share too small to mean the branch' => [['searches' => 100, 'origins' => [0 => 71, 11 => 29]], false],
            'only from its own branch' => [['searches' => 100, 'origins' => [20 => 100]], false],
            'nothing in it to buy' => [['products' => 0], false],
            'left out of the menu' => [['hidden' => true], false],
        ];
    }

    /** @param array<string,mixed> $change */
    #[DataProvider('straps')]
    public function testOnlyAFrequentSearchWithAClearOriginIsWorthAPlace(array $change, bool $offered): void
    {
        $facts = EvidenceFixture::of($this->categories($change));
        self::assertCount((int)$offered, $this->shop()->propose($this->tree(), $facts, static fn (): bool => true));
    }

    public function testACategoryThePanelAlreadyShowsAndAPanelWithoutAListAreLeftAlone(): void
    {
        $facts = EvidenceFixture::of($this->categories());
        $yes = static fn (): bool => true;
        self::assertSame([], $this->shop()->propose($this->tree(self::STRAPS), $facts, $yes));
        self::assertSame([], $this->shop()->propose($this->tree(31, 'cats'), $facts, $yes));
    }

    public function testTheAnswerBelongsToThePanelAsWellAsToTheCategory(): void
    {
        $facts = EvidenceFixture::of($this->categories());
        $asked = [];
        $rows = $this->shop()->propose(
            $this->tree(),
            $facts,
            static function (string $id, int $value, int $total) use (&$asked): bool {
                $asked[] = [$id, $value, $total];
                return false;
            }
        );
        self::assertSame([], $rows);
        self::assertSame([[hash('sha256', 'add:21:bags'), 184, 0]], $asked);
    }

    /**
     * @param array<string,mixed> $straps
     * @return list<Category>
     */
    private function categories(array $straps = []): array
    {
        /** @var Category $changed */
        $changed = $straps + EvidenceFixture::category(
            self::STRAPS,
            20,
            'Straps',
            184,
            'strap',
            [0 => 33, 10 => 100, 11 => 31, 20 => 20]
        );

        return [
            EvidenceFixture::category(10, 2, 'Bags'),
            EvidenceFixture::category(11, 10, 'Totes'),
            EvidenceFixture::category(20, 2, 'Accessories'),
            $changed,
            EvidenceFixture::category(31, 2, 'Care'),
        ];
    }

    private function tree(int $linked = 31, string $kind = 'links'): TreeInterface
    {
        $list = $kind === 'links'
            ? ['id' => 'care', 'k' => 'links', 't' => ['*' => 'Looking after it'], 'kids' => [
                ['id' => 'one', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => $linked]],
            ]]
            : ['id' => 'care', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 31]];

        return TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'bags', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega', 'kids' => [
                ['id' => 'left', 'k' => 'col', 'w' => 6, 'kids' => [
                    ['id' => 'all', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 10]],
                ]],
                ['id' => 'right', 'k' => 'col', 'w' => 6, 'kids' => [$list]],
            ]],
            ['id' => 'more', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 20], 'sub' => 'drop', 'kids' => [
                ['id' => 'there', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::STRAPS]],
            ]],
        ]));
    }

    private function shop(): SearchedElsewhere
    {
        return new SearchedElsewhere(
            new CategoryTree(),
            new LinkedCategories(),
            new PartTitles(new ShownTitle()),
            new PartPlaces()
        );
    }
}
