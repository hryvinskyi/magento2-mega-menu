<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\PictureWriterFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each part is written with the design of its own it was saved with, its picture made at the size it is shown at
 */
class OwnDesignWritingTest extends TestCase
{
    private const HOME = ['id' => 'i_home', 'k' => 'item', 't' => ['*' => 'Home'], 'link' => ['k' => 'none']];

    public function testAnItemCarriesItsOwnValuesApartFromItsIconAndWhereTheIconStands(): void
    {
        $shop = new F();

        $entry = $shop->write([self::HOME + ['ds' => [
            'c' => '#ffffff',
            'fw' => 600,
            'ic' => ['k' => 'icon', 'v' => 'star', 'pos' => 'above'],
        ]]])->getEntries()[0];

        $design = $entry->getDesign();
        self::assertSame(['c' => '#ffffff', 'fw' => 600], $design?->getValues());
        self::assertSame(['star', 'above', null], [$design->getIcon(), $design->getIconPlace(), $design->getPicture()]);
        self::assertSame([], $shop->pictures->requests);
    }

    public function testAnIconFromASetIsWrittenWithItsSetAndOneOfTheMenusOwnWithNone(): void
    {
        $beside = ['ic' => ['k' => 'icon', 'v' => 'house-2', 'set' => 'strokes', 'pos' => 'before']];

        $entries = (new F())->write([
            self::HOME + ['ds' => $beside],
            ['id' => 'i_new'] + self::HOME + ['ds' => ['ic' => ['k' => 'icon', 'v' => 'star']]],
        ])->getEntries();

        self::assertSame(
            [['house-2', 'strokes'], ['star', '']],
            array_map(
                static fn (WrittenEntryInterface $entry): array => [
                    $entry->getDesign()?->getIcon(),
                    $entry->getDesign()?->getIconSet(),
                ],
                $entries
            )
        );
    }

    /**
     * @return array<string, array{string, bool, int, int|null}>
     */
    public static function pictures(): array
    {
        return [
            'before the title' => ['before', false, 22, 22],
            'above the title' => ['above', false, 44, 44],
            'a picture that cannot be made' => ['before', true, 22, null],
        ];
    }

    #[DataProvider('pictures')]
    public function testAnItemsPictureIsMadeAtTheSizeItIsShownAtAndAPictureThatCannotBeMadeLeavesTheItemWithoutIt(
        string $place,
        bool $missing,
        int $asked,
        ?int $made
    ): void {
        $shop = new F();
        $shop->pictures->missing = $missing ? ['wysiwyg/new.png'] : [];

        $entry = $shop->write([self::HOME + ['ds' => [
            'ic' => ['k' => 'img', 'v' => 'wysiwyg/new.png', 'pos' => $place],
        ]]])->getEntries()[0];

        self::assertSame([[F::STORE, 'wysiwyg/new.png', $asked, $asked, '']], $shop->pictures->requests);
        self::assertSame('Home', $entry->getTitle());
        self::assertSame($made, $entry->getDesign()?->getPicture()?->getWidth());
        self::assertSame(
            $made === null ? null : PictureWriterFake::url('wysiwyg/new.png', 2 * $made, 2 * $made),
            $entry->getDesign()?->getPicture()?->getUrl2x()
        );
    }

    public function testAGroupInTheBarGivesItsOwnDesignToEachCategoryItHolds(): void
    {
        $shop = (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(11, F::ROOT, 'Bags')->stocked(11);

        $entries = $shop->write([
            ['id' => 'g_top', 'k' => 'cats', 'root' => ['k' => 'root'], 'ds' => ['c' => '#231f1a', 'r' => 6]],
        ])->getEntries();

        self::assertSame(
            [['c' => '#231f1a', 'r' => 6], ['c' => '#231f1a', 'r' => 6]],
            array_map(
                static fn (WrittenEntryInterface $entry): ?array => $entry->getDesign()?->getValues(),
                $entries
            )
        );
    }

    public function testAColumnAndABlockInsideItCarryTheirOwnDesign(): void
    {
        $panel = (new F())->write([[
            'id' => 'i_a', 'k' => 'item', 't' => ['*' => 'A'], 'link' => ['k' => 'none'], 'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1', 'k' => 'col', 'w' => 12, 'ds' => ['bg' => '#f3eee6', 'line' => true],
                'kids' => [[
                    'id' => 'b_1', 'k' => 'links', 't' => ['*' => 'Help'], 'ds' => ['h' => ['fw' => 700]],
                    'kids' => [
                        ['id' => 'l_1', 'k' => 'link', 't' => ['*' => 'Sale'],
                            'link' => ['k' => 'url', 'u' => '/sale']],
                    ],
                ]],
            ]],
        ]])->getEntries()[0]->getSubmenu();

        $column = $panel?->getColumns()[0];
        self::assertSame(['bg' => '#f3eee6', 'line' => true], $column?->getDesign()?->getValues());
        self::assertSame(['h' => ['fw' => 700]], $column->getBlocks()[0]->getDesign()?->getValues());
    }
}
