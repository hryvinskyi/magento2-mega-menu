<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Block;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\PictureWriterFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A category group standing in a column of a panel, over Women, whose subcategories are Dresses (5 listed, 3 in
 * stock, with a picture) and Skirts (4 listed, 1 in stock, without one)
 */
class CategoryGroupBlockTest extends TestCase
{
    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->figures(10, 9, 4, true)
            ->category(20, 10, 'Dresses', true, true, 'catalog/category/dresses.jpg')->figures(20, 5, 3, true)
            ->category(21, 10, 'Skirts')->figures(21, 4, 1, true);
    }

    /**
     * The block a panel's only column holds, or null when the block was left out
     *
     * @param array<string,mixed> $fields
     */
    private static function written(F $shop, array $fields): ?WrittenBlockInterface
    {
        $item = [
            'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1', 'k' => 'col', 'w' => 12,
                'kids' => [['id' => 'b_1', 'k' => 'cats'] + $fields + ['root' => ['k' => 'cat', 'id' => 10]]],
            ]],
        ];
        $panel = $shop->write([$item])->getEntries()[0]->getSubmenu();

        return $panel?->getColumns()[0]->getBlocks()[0];
    }

    /**
     * @return array<string, array{bool, bool, list<int|null>}>
     */
    public static function counts(): array
    {
        return [
            'the shop hides out-of-stock products: those in stock' => [true, true, [3, 1]],
            'the shop shows out-of-stock products: every listed product' => [true, false, [5, 4]],
            'the group shows no numbers' => [false, true, [null, null]],
        ];
    }

    /**
     * @param list<int|null> $counts
     */
    #[DataProvider('counts')]
    public function testTheNumberBesideACategoryIsTheNumberOfProductsItsPageLists(
        bool $count,
        bool $hides,
        array $counts
    ): void {
        $shop = $this->shop();
        $shop->stock->hides = $hides;

        $block = self::written($shop, ['count' => $count]);

        self::assertNotNull($block);
        self::assertSame(['Dresses', 'Skirts'], F::titles($block->getEntries()));
        self::assertSame($counts, array_map(
            static fn (WrittenEntryInterface $entry): ?int => $entry->getCount(),
            $block->getEntries()
        ));
    }

    public function testTheAllLinkLeadsToTheGroupsCategoryUnderItsNameWithTheNumberItsPageLists(): void
    {
        $all = self::written($this->shop(), ['viewAll' => true, 'count' => true])?->getAll();

        self::assertNotNull($all);
        self::assertSame('Women', $all->getTitle());
        self::assertSame(F::url(10), $all->getLink()?->getUrl());
        self::assertSame('c10', $all->getLink()->getTarget());
        self::assertSame(4, $all->getCount());
        self::assertSame('b_1:10', $all->getKey());
        self::assertSame('b_1', $all->getPartId());
    }

    public function testAGroupOverTheStoreViewsRootCategoryHasNoAllLinkAndNoHeadingOfItsOwn(): void
    {
        $block = self::written($this->shop(), ['root' => ['k' => 'root'], 'viewAll' => true]);

        self::assertNotNull($block);
        self::assertSame(['Women'], F::titles($block->getEntries()));
        self::assertNull($block->getAll());
        self::assertSame('', $block->getTitle());
    }

    /**
     * @return array<string, array{array<string,mixed>, string}>
     */
    public static function headings(): array
    {
        return [
            'a title typed for the group' => [['t' => ['*' => 'Shop women']], 'Shop women'],
            'no title typed: the name of its category' => [[], 'Women'],
        ];
    }

    /**
     * @param array<string,mixed> $fields
     */
    #[DataProvider('headings')]
    public function testTheHeadingIsTheTitleTypedForTheGroupElseTheNameOfItsCategory(
        array $fields,
        string $heading
    ): void {
        $block = self::written($this->shop(), $fields);

        self::assertSame($heading, $block?->getTitle());
        self::assertSame('b_1', $block->getKey());
        self::assertSame('cats', $block->getKind());
    }

    /**
     * @return array<string, array{array<string,mixed>, string, list<list<mixed>|null>}>
     */
    public static function shows(): array
    {
        $dresses = [
            PictureWriterFake::url('catalog/category/dresses.jpg', 320, 320),
            PictureWriterFake::url('catalog/category/dresses.jpg', 640, 640),
            320,
            320,
            'Dresses',
        ];

        return [
            'as tiles: the picture of each category that has one' => [['show' => 'tiles'], 'tiles', [$dresses, null]],
            'as links: no picture' => [[], 'links', [null, null]],
        ];
    }

    /**
     * @param array<string,mixed> $fields
     * @param list<list<mixed>|null> $pictures
     */
    #[DataProvider('shows')]
    public function testAsTilesEachCategoryCarriesItsPictureShownAt320By320(
        array $fields,
        string $show,
        array $pictures
    ): void {
        $block = self::written($this->shop(), $fields);

        self::assertNotNull($block);
        self::assertSame(['show' => $show], $block->getValues());
        self::assertSame($pictures, array_map(static function (WrittenEntryInterface $entry): ?array {
            $picture = $entry->getPicture();

            return $picture === null ? null : [
                $picture->getUrl(),
                $picture->getUrl2x(),
                $picture->getWidth(),
                $picture->getHeight(),
                $picture->getAlt(),
            ];
        }, $block->getEntries()));
    }

    public function testAGroupWithNoEntryIsLeftOut(): void
    {
        $shop = $this->shop()->category(30, F::ROOT, 'Gifts')->stocked(30);

        self::assertNull(self::written($shop, ['root' => ['k' => 'cat', 'id' => 30], 'viewAll' => true]));
    }
}
