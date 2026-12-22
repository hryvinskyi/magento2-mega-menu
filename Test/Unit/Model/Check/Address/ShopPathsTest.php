<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\Address\FilePaths;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Hryvinskyi\MegaMenu\Model\Check\Address\ShopPaths;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PathLookupFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreAddressFake;
use PHPUnit\Framework\TestCase;

/**
 * A path of the shop answers when a lookup of its store view knows it, is undecided when only a visit can tell, and
 * is missing otherwise
 */
class ShopPathsTest extends TestCase
{
    public function testAPathIsJudgedByWhatTheShopWouldBeAskedFor(): void
    {
        $paths = $this->paths(new PathLookupFake(PathVerdict::Answers, 1, ['sale.html', '2026']));

        self::assertEquals(
            [
                '/' => PathVerdict::Answers,
                '/?utm_source=menu' => PathVerdict::Answers,
                '/sale.html' => PathVerdict::Answers,
                '/sale.html?color=9#top' => PathVerdict::Answers,
                '/sale.html/' => PathVerdict::Answers,
                '/2026' => PathVerdict::Answers,
                '/outlet.html' => PathVerdict::Missing,
                '/lookbook' => PathVerdict::Missing,
                '/size-guide.pdf' => PathVerdict::Undecided,
                '/media/sale.html' => PathVerdict::Undecided,
            ],
            $paths->verdicts(1, [
                '/', '/?utm_source=menu', '/sale.html', '/sale.html?color=9#top', '/sale.html/', '/2026',
                '/outlet.html', '/lookbook', '/size-guide.pdf', '/media/sale.html',
            ])
        );
        self::assertEquals(['/sale.html' => PathVerdict::Missing], $paths->verdicts(2, ['/sale.html']));
    }

    public function testALookupIsAskedOnlyAboutThePathsNoEarlierOneKnew(): void
    {
        $first = new PathLookupFake(PathVerdict::Answers, 1, ['contact']);
        $second = new PathLookupFake(PathVerdict::Answers, 1, ['sale']);
        $third = new PathLookupFake(PathVerdict::Answers, 1, []);

        (new ShopPaths(new StoreAddressFake(), [$first, $second, $third]))
            ->verdicts(1, ['/contact', '/sale', '/sale?p=2']);

        self::assertSame([[['contact', 'sale']], [['sale']], []], [$first->asked, $second->asked, $third->asked]);
    }

    public function testAPathIsVisitedAfterTheAddressOfItsStoreView(): void
    {
        self::assertSame(
            'https://shop.test/de/size-guide.pdf?v=2',
            $this->paths()->addressOf(1, '/size-guide.pdf?v=2')
        );
    }

    /**
     * The verdicts of a lookup, with the files of the shop left to a visit
     *
     * @param PathLookupFake ...$lookups
     * @return ShopPaths
     */
    private function paths(PathLookupFake ...$lookups): ShopPaths
    {
        return new ShopPaths(
            new StoreAddressFake('https://shop.test/de/'),
            [...$lookups, new FilePaths(['html' => true], ['media' => true])]
        );
    }
}
