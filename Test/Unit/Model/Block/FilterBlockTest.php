<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Block;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Filter links in a column of a panel, over Women, whose listed products are red (3 of them, in stock) or blue (one,
 * out of stock); Sale is served at an address that has a query of its own, and Archive is switched off
 */
class FilterBlockTest extends TestCase
{
    private const SALE_URL = 'https://shop.test/de/sale.html?season=summer';
    private const LONGEST_CODE = 'a23456789b123456789c123456789d123456789e123456789f1234567890';

    private function shop(): F
    {
        $shop = (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(11, F::ROOT, 'Sale', true, true, '', self::SALE_URL)->stocked(11)
            ->category(12, F::ROOT, 'Archive', false)->stocked(12);
        foreach ([10, 11, 12] as $category) {
            $shop->attributeValues
                ->value($category, 'color', 5, 'Red', 3, '#cc0000')
                ->value($category, 'color', 6, 'Blue', 1, '#0000cc', false);
        }

        return $shop;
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
                'kids' => [
                    ['id' => 'b_1', 'k' => 'filter'] + $fields
                        + ['attr' => 'color', 'cat' => ['k' => 'cat', 'id' => 10]],
                ],
            ]],
        ];
        $panel = $shop->write([$item])->getEntries()[0]->getSubmenu();

        return $panel?->getColumns()[0]->getBlocks()[0];
    }

    /**
     * @param list<WrittenEntryInterface> $entries
     * @return list<array{string, string, string|null, int|null, string}>
     */
    private static function links(array $entries): array
    {
        return array_map(
            static fn (WrittenEntryInterface $entry): array => [
                $entry->getKey(),
                $entry->getTitle(),
                $entry->getLink()?->getUrl(),
                $entry->getCount(),
                $entry->getSwatch(),
            ],
            $entries
        );
    }

    /**
     * @return array<string, array{bool, list<array{string, string, string, null, string}>}>
     */
    public static function stockDisplay(): array
    {
        $red = ['b_1:5', 'Red', F::url(10) . '?color=5', null, ''];
        $blue = ['b_1:6', 'Blue', F::url(10) . '?color=6', null, ''];

        return [
            'the shop hides out-of-stock products: values of products in stock' => [true, [$red]],
            'the shop shows out-of-stock products: values of every listed product' => [false, [$red, $blue]],
        ];
    }

    /**
     * @param list<array{string, string, string, null, string}> $links
     */
    #[DataProvider('stockDisplay')]
    public function testThereIsOneLinkForEachValueUnderItsLabelLeadingToTheCategoryWithTheAttributeSetToIt(
        bool $hides,
        array $links
    ): void {
        $shop = $this->shop();
        $shop->stock->hides = $hides;

        $block = self::written($shop, ['t' => ['*' => 'Colour']]);

        self::assertNotNull($block);
        self::assertSame('filter', $block->getKind());
        self::assertSame('Colour', $block->getTitle());
        self::assertSame(['show' => 'links', 'attribute' => 'color'], $block->getValues());
        self::assertSame($links, self::links($block->getEntries()));
    }

    public function testACategoryAddressThatAlreadyHasAQueryKeepsIt(): void
    {
        $block = self::written($this->shop(), ['cat' => ['k' => 'cat', 'id' => 11]]);

        self::assertSame(self::SALE_URL . '&color=5', $block?->getEntries()[0]->getLink()?->getUrl());
    }

    public function testWithNumbersAndSwatchesEachLinkCarriesTheNumberOfItsProductsAndItsSwatch(): void
    {
        $block = self::written($this->shop(), ['count' => true, 'show' => 'swatches']);

        self::assertNotNull($block);
        self::assertSame([['b_1:5', 'Red', F::url(10) . '?color=5', 3, '#cc0000']], self::links($block->getEntries()));
        self::assertSame('swatches', $block->getValues()['show']);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function leftOut(): array
    {
        return [
            'a category that is not available' => [['cat' => ['k' => 'cat', 'id' => 12]]],
            'the store view\'s root category, which has no page to narrow' => [['cat' => ['k' => 'root']]],
            'an attribute no listed product has a value of' => [['attr' => 'size']],
        ];
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('leftOut')]
    public function testTheBlockIsLeftOutWhenThereIsNoValueToLinkTo(array $fields): void
    {
        self::assertNull(self::written($this->shop(), $fields));
    }

    public function testAnAttributeCodeOfSixtyCharactersIsTaken(): void
    {
        $shop = $this->shop();
        $shop->attributeValues->value(10, self::LONGEST_CODE, 9, 'Linen');

        self::assertNotNull(self::written($shop, ['attr' => self::LONGEST_CODE]));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedCodes(): array
    {
        return [
            'a character other than lower-case letters, digits and "_"' => ['colour-name'],
            'a first character that is not a letter' => ['9colour'],
            'more than 60 characters' => [self::LONGEST_CODE . 'x'],
        ];
    }

    #[DataProvider('malformedCodes')]
    public function testAnAttributeCodeThatIsNotOneIsRefused(string $code): void
    {
        try {
            self::written($this->shop(), ['attr' => $code]);
            self::fail('The attribute code was accepted.');
        } catch (InvalidTreeException $e) {
            self::assertSame('kids[0].kids[0].kids[0].attr', $e->getPath());
        }
    }
}
