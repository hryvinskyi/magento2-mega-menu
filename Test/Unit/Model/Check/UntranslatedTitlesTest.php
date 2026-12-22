<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\UntranslatedTitles;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewMapFake;
use PHPUnit\Framework\TestCase;

/**
 * A title typed for every store view shows in the default store view's language wherever no title of a store view's
 * own is typed; that is counted for each store view written in another language, and only for titles typed by hand
 */
class UntranslatedTitlesTest extends TestCase
{
    public function testTitlesTypedOnlyForEveryStoreViewAreCountedForAStoreViewInAnotherLanguage(): void
    {
        $tree = [
            CheckFixture::part('a', 'item', ['t' => ['*' => 'Sale']]),
            CheckFixture::part('b', 'item', ['t' => ['*' => 'New', 'de' => 'Neu']], [
                CheckFixture::part('c', 'col', [], [CheckFixture::part('l', 'links', ['t' => ['*' => 'Gifts']])]),
            ]),
            CheckFixture::part('d', 'item'),
        ];

        self::assertSame(
            [['untranslated_titles', 'warn', null, 2, ['titles' => 2]]],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject($tree, [1, 2, 3])))
        );
    }

    public function testTitlesTranslatedForEveryStoreViewInAnotherLanguageSayOk(): void
    {
        $tree = [CheckFixture::part('a', 'item', ['t' => ['*' => 'Sale', 'de' => 'Ausverkauf']])];

        self::assertSame(
            [['untranslated_titles', 'ok', null, null, []]],
            CheckFixture::rows($this->check()->findings(CheckFixture::subject($tree, [1, 2, 3])))
        );
    }

    /**
     * The check over three store views: the default one, one in German and one more in the default's language
     *
     * @return UntranslatedTitles
     */
    private function check(): UntranslatedTitles
    {
        $views = new StoreViewMapFake([1 => ['en', 'en_US'], 2 => ['de', 'de_DE'], 3 => ['gb', 'en_GB']]);

        return new UntranslatedTitles(new CheckFixture(), $views, $views, $views);
    }
}
