<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\PictureWithoutAlt;
use Hryvinskyi\MegaMenu\Model\Check\StoreSpread;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewMapFake;
use PHPUnit\Framework\TestCase;

/**
 * A part that shows a picture of its own needs words for it in every store view checked: one without them, wherever
 * it stands, is an error for the store views that lack them
 */
class PictureWithoutAltTest extends TestCase
{
    private const PICTURE = ['file' => 'mega_menu/sale.jpg', 'w' => 400, 'h' => 300];

    public function testAPictureWithoutWordsInAnyStoreViewIsOneErrorForAllOfThem(): void
    {
        $banner = CheckFixture::part('b1', 'banner', ['img' => self::PICTURE]);
        $tree = [CheckFixture::part('i1', 'item', [], [CheckFixture::part('c1', 'col', [], [$banner])])];

        self::assertSame(
            [['picture_without_alt', 'error', 'b1', null, []]],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject($tree, [1, 2])))
        );
    }

    public function testWordsTypedForOneStoreViewOnlyLeaveTheOtherStoreViewWithout(): void
    {
        $banner = CheckFixture::part('b1', 'banner', ['img' => self::PICTURE, 'alt' => ['de' => 'Ausverkauf']]);

        self::assertSame(
            [['picture_without_alt', 'error', 'b1', 1, []]],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject([$banner], [1, 2])))
        );
    }

    public function testEveryPictureWithWordsAndAPartWithoutAPictureSayOk(): void
    {
        $banner = CheckFixture::part('b1', 'banner', ['img' => self::PICTURE, 'alt' => ['*' => 'Sale']]);
        $links = CheckFixture::part('l1', 'links', ['t' => ['*' => 'More']]);

        self::assertSame(
            [['picture_without_alt', 'ok', null, null, []]],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject([$banner, $links], [1, 2])))
        );
    }

    private function check(): PictureWithoutAlt
    {
        return new PictureWithoutAlt(
            new CheckFixture(),
            new StoreViewMapFake([1 => ['en', 'en_US'], 2 => ['de', 'de_DE']]),
            new ShownTitle(),
            new StoreSpread()
        );
    }
}
