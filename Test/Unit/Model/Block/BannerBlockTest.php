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
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A banner in a column of a panel, over the category Women and the disabled category Last season
 */
class BannerBlockTest extends TestCase
{
    private const PICTURE = ['file' => 'mega_menu/summer.jpg', 'w' => 300, 'h' => 375];

    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(13, F::ROOT, 'Last season', false)->stocked(13);
    }

    /**
     * The block a panel's only column holds, or null when the block was left out
     *
     * @param array<string,mixed> $fields
     */
    private static function written(F $shop, array $fields): ?WrittenBlockInterface
    {
        $panel = $shop->write([self::item($fields)])->getEntries()[0]->getSubmenu();

        return $panel?->getColumns()[0]->getBlocks()[0];
    }

    /**
     * An item whose panel holds a banner
     *
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    private static function item(array $fields): array
    {
        return [
            'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1', 'k' => 'col', 'w' => 12,
                'kids' => [['id' => 'b_1', 'k' => 'banner'] + $fields],
            ]],
        ];
    }

    public function testABannerNamesItsPictureAtTheShownSizeAndTwiceThatWithItsAlternativeTextHeadingAndLink(): void
    {
        $shop = $this->shop();

        $block = self::written($shop, [
            'img' => self::PICTURE,
            'alt' => ['*' => 'A summer dress', 'de' => 'Ein Sommerkleid'],
            'kicker' => ['*' => 'New'],
            't' => ['*' => 'Summer'],
            'cta' => ['*' => 'Shop now'],
            'link' => ['k' => 'cat', 'id' => 10],
            'tone' => 'light',
        ]);

        self::assertNotNull($block);
        self::assertSame([[F::STORE, 'mega_menu/summer.jpg', 300, 375, 'Ein Sommerkleid']], $shop->pictures->requests);
        $picture = $block->getPicture();
        self::assertSame(PictureWriterFake::url('mega_menu/summer.jpg', 300, 375), $picture?->getUrl());
        self::assertSame(PictureWriterFake::url('mega_menu/summer.jpg', 600, 750), $picture->getUrl2x());
        self::assertSame(
            [300, 375, 'Ein Sommerkleid'],
            [$picture->getWidth(), $picture->getHeight(), $picture->getAlt()]
        );
        self::assertSame('Summer', $block->getTitle());
        self::assertSame('banner', $block->getKind());
        self::assertSame(F::url(10), $block->getLink()?->getUrl());
        self::assertSame(['kicker' => 'New', 'cta' => 'Shop now', 'tone' => 'light'], $block->getValues());
    }

    public function testABannerWithoutALinkOrATonePutsItsPictureOnADarkToneWithNoLink(): void
    {
        $block = self::written($this->shop(), ['img' => self::PICTURE]);

        self::assertNotNull($block);
        self::assertNull($block->getLink());
        self::assertSame(['kicker' => '', 'cta' => '', 'tone' => 'dark'], $block->getValues());
    }

    /**
     * @return array<string, array{bool, string|null}>
     */
    public static function unavailable(): array
    {
        return [
            'the shop leaves such links out: no link' => [true, null],
            'the shop keeps showing them: the address it would have' => [false, F::url(13)],
        ];
    }

    #[DataProvider('unavailable')]
    public function testABannerLinkingToADisabledCategoryFollowsTheSettingForSuchLinks(
        bool $leavesOut,
        ?string $url
    ): void {
        $shop = $this->shop();
        $shop->config->leavesOutUnavailable = $leavesOut;

        $block = self::written($shop, ['img' => self::PICTURE, 'link' => ['k' => 'cat', 'id' => 13]]);

        self::assertNotNull($block);
        self::assertSame($url, $block->getLink()?->getUrl());
    }

    public function testABannerWhosePictureCannotBeMadeIsLeftOut(): void
    {
        $shop = $this->shop();
        $shop->pictures->missing = ['mega_menu/summer.jpg'];

        self::assertNull(self::written($shop, ['img' => self::PICTURE, 't' => ['*' => 'Summer']]));
    }

    /**
     * @return array<string, array{array<string,mixed>, string}>
     */
    public static function refusals(): array
    {
        $picture = static fn (array $fields): array => ['img' => $fields + self::PICTURE];

        return [
            'an absolute path' => [$picture(['file' => '/etc/passwd']), 'img.file'],
            'a path that climbs out of its folder' => [$picture(['file' => 'wysiwyg/../a.jpg']), 'img.file'],
            'a path outside the folder of the menu' => [$picture(['file' => 'catalog/x.jpg']), 'img.file'],
            'a file that is no picture of an accepted type' => [$picture(['file' => 'mega_menu/x.svg']), 'img.file'],
            'a backslash' => [$picture(['file' => 'mega_menu\\x.jpg']), 'img.file'],
            'a width of 0' => [$picture(['w' => 0]), 'img.w'],
            'a width of 2001' => [$picture(['w' => 2001]), 'img.w'],
        ];
    }

    /**
     * @param array<string,mixed> $fields
     */
    #[DataProvider('refusals')]
    public function testABannerWhosePictureIsNotRightIsRefusedAtTheFieldAtFault(array $fields, string $field): void
    {
        try {
            $this->shop()->write([self::item($fields)]);
            self::fail('The banner was accepted.');
        } catch (InvalidTreeException $e) {
            self::assertSame('kids[0].kids[0].kids[0].' . $field, $e->getPath());
        }
    }

    public function testAPictureFromTheFolderOfTheMediaBrowserIsAccepted(): void
    {
        $shop = $this->shop();

        $block = self::written($shop, ['img' => ['file' => 'wysiwyg/a.jpg'] + self::PICTURE]);

        self::assertSame([[F::STORE, 'wysiwyg/a.jpg', 300, 375, '']], $shop->pictures->requests);
        self::assertSame(PictureWriterFake::url('wysiwyg/a.jpg', 300, 375), $block?->getPicture()?->getUrl());
    }

    public function testAPictureOfTheLargestSizeIsAccepted(): void
    {
        $block = self::written($this->shop(), ['img' => ['file' => 'mega_menu/a.JPEG', 'w' => 2000, 'h' => 1]]);

        self::assertSame(2000, $block?->getPicture()?->getWidth());
    }
}
