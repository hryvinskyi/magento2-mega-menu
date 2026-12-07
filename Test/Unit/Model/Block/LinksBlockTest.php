<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Block;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A block of links chosen by hand, in a column of a panel, over the category Women and the page `contact`
 * ("Contact us"); the page `imprint` is not in the store view
 */
class LinksBlockTest extends TestCase
{
    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->page('contact', 'Contact us');
    }

    /**
     * The block a panel's only column holds, or null when the block was left out
     *
     * @param list<array<string,mixed>> $links
     * @param array<string,mixed> $fields
     */
    private static function written(F $shop, array $links, array $fields = []): ?WrittenBlockInterface
    {
        $item = [
            'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
            'kids' => [[
                'id' => 'c_1', 'k' => 'col', 'w' => 12,
                'kids' => [['id' => 'b_1', 'k' => 'links'] + $fields + ['kids' => $links]],
            ]],
        ];
        $panel = $shop->write([$item])->getEntries()[0]->getSubmenu();

        return $panel?->getColumns()[0]->getBlocks()[0];
    }

    public function testABlockCarriesItsHeadingAndEachLinkUnderTheTitleTypedForItElseTheNameOfWhatItLeadsTo(): void
    {
        $block = self::written($this->shop(), [
            ['id' => 'l_women', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 10]],
            [
                'id' => 'l_contact', 'k' => 'link', 't' => ['*' => 'Talk to us'],
                'link' => ['k' => 'cms', 'id' => 'contact'],
            ],
        ], ['t' => ['*' => 'Popular']]);

        self::assertNotNull($block);
        self::assertSame('Popular', $block->getTitle());
        self::assertSame('links', $block->getKind());
        $entries = $block->getEntries();
        self::assertSame(['Women', 'Talk to us'], F::titles($entries));
        self::assertSame(['l_women', 'l_contact'], [$entries[0]->getKey(), $entries[1]->getKey()]);
        self::assertSame(F::url(10), $entries[0]->getLink()?->getUrl());
        self::assertSame(ReferenceKindsFixture::BASE . 'contact', $entries[1]->getLink()?->getUrl());
    }

    /**
     * @return array<string, array{bool, list<string>}>
     */
    public static function unavailable(): array
    {
        return [
            'the shop leaves such links out' => [true, ['Women']],
            'the shop keeps showing them' => [false, ['Women', 'Imprint']],
        ];
    }

    /**
     * @param list<string> $titles
     */
    #[DataProvider('unavailable')]
    public function testALinkToAPageNotInTheStoreViewFollowsTheSettingForSuchLinks(bool $leavesOut, array $titles): void
    {
        $shop = $this->shop();
        $shop->config->leavesOutUnavailable = $leavesOut;

        $block = self::written($shop, [
            ['id' => 'l_women', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 10]],
            [
                'id' => 'l_imprint', 'k' => 'link', 't' => ['*' => 'Imprint'],
                'link' => ['k' => 'cms', 'id' => 'imprint'],
            ],
        ]);

        self::assertSame($titles, F::titles($block?->getEntries() ?? []));
    }

    public function testABlockLeftWithNoLinkIsLeftOut(): void
    {
        $block = self::written($this->shop(), [
            [
                'id' => 'l_imprint', 'k' => 'link', 't' => ['*' => 'Imprint'],
                'link' => ['k' => 'cms', 'id' => 'imprint'],
            ],
        ], ['t' => ['*' => 'Popular']]);

        self::assertNull($block);
    }
}
