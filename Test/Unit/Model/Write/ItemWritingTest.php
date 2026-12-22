<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ItemWritingTest extends TestCase
{
    private const HOME = ['id' => 'i_home', 'k' => 'item', 't' => ['*' => 'Home'], 'link' => ['k' => 'none']];

    /**
     * @return array<string, array{array<string, string>|null, string}>
     */
    public static function typedTitles(): array
    {
        return [
            'no title of its own' => [null, 'Bags'],
            'a title typed for the default and none for the store view' => [['*' => 'All bags'], 'All bags'],
            'a title typed for the store view beside the default' => [
                ['*' => 'All bags', 'en' => 'Every bag', 'de' => 'Taschen'],
                'Taschen',
            ],
        ];
    }

    /**
     * @param array<string,string>|null $typed
     */
    #[DataProvider('typedTitles')]
    public function testAnItemShowsTheTitleOfTheStoreViewElseTheDefaultElseTheNameOfItsCategory(
        ?array $typed,
        string $shown
    ): void {
        $shop = (new F())->category(12, F::ROOT, 'Bags')->stocked(12);
        $item = ['id' => 'i_bags', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 12]];

        $entry = $shop->write([$item + ($typed === null ? [] : ['t' => $typed])])->getEntries()[0];

        self::assertSame($shown, $entry->getTitle());
        self::assertSame(F::url(12), $entry->getLink()?->getUrl());
        self::assertSame('c12', $entry->getLink()->getTarget());
    }

    public function testAnItemCarriesItsBadgeItsHighlightAndTheScreensItIsHiddenOn(): void
    {
        $hidden = ['a' => ['xs' => true, 's' => true], 'b' => ['l' => true]];

        $entry = (new F())->write([self::HOME + ['badge' => 'New', 'hl' => true, 'hide' => $hidden]])->getEntries()[0];

        self::assertSame('i_home', $entry->getKey());
        self::assertSame('i_home', $entry->getPartId());
        self::assertSame('New', $entry->getBadge());
        self::assertTrue($entry->isHighlighted());
        self::assertSame(['a' => ['xs', 's'], 'b' => ['l']], $entry->getHidden());
        self::assertNull($entry->getLink());
    }

    /**
     * @return array<string, array{bool, array<string, mixed>, array<string, string>|null, array{string, ?string}|null}>
     */
    public static function unavailableThings(): array
    {
        return [
            'a disabled category, left out until it is back' => [true, ['k' => 'cat', 'id' => 13], null, null],
            'a disabled category, shown: its name and the address it would have' => [
                false,
                ['k' => 'cat', 'id' => 13],
                null,
                ['Last season', F::url(13)],
            ],
            'a page that is switched off, left out until it is back' => [
                true,
                ['k' => 'cms', 'id' => 'fair'],
                null,
                null,
            ],
            'a page that is switched off, shown: its title and the address it would have' => [
                false,
                ['k' => 'cms', 'id' => 'fair'],
                null,
                ['Summer fair', ReferenceKindsFixture::BASE . 'fair'],
            ],
            'a page the store view does not have, shown: the typed title without a link' => [
                false,
                ['k' => 'cms', 'id' => 'imprint'],
                ['*' => 'Imprint'],
                ['Imprint', null],
            ],
            'a category that does not exist, shown, with no title typed: nothing to show' => [
                false,
                ['k' => 'cat', 'id' => 99],
                null,
                null,
            ],
        ];
    }

    /**
     * @param array<string,mixed> $link
     * @param array<string,string>|null $typed
     * @param array{string,?string}|null $written the title and address, null when the item is left out
     */
    #[DataProvider('unavailableThings')]
    public function testAnItemToSomethingUnavailableFollowsTheSetting(
        bool $leaveOut,
        array $link,
        ?array $typed,
        ?array $written
    ): void {
        $shop = (new F())->category(13, F::ROOT, 'Last season', false)->page('fair', 'Summer fair', false);
        $shop->config->leavesOutUnavailable = $leaveOut;
        $item = ['id' => 'i_x', 'k' => 'item', 'link' => $link] + ($typed === null ? [] : ['t' => $typed]);

        $entries = $shop->write([$item, self::HOME])->getEntries();

        if ($written === null) {
            self::assertSame(['Home'], F::titles($entries));
            return;
        }
        self::assertSame([$written[0], 'Home'], F::titles($entries));
        self::assertSame($written[1], $entries[0]->getLink()?->getUrl());
    }

    /**
     * @return array<string, array{bool, array<string, mixed>, list<string>, \Closure(F): F}>
     */
    public static function emptyCategories(): array
    {
        $empty = static fn (F $shop): F => $shop->figures(12, 2, 0, false);

        return [
            'nothing to buy in it or below it, left out until it has products' => [
                true,
                ['k' => 'cat', 'id' => 12],
                ['Home'],
                $empty,
            ],
            'nothing to buy in it or below it, kept showing' => [
                false,
                ['k' => 'cat', 'id' => 12],
                ['Bags', 'Home'],
                $empty,
            ],
            'nothing of its own, something to buy below it' => [
                true,
                ['k' => 'cat', 'id' => 12],
                ['Bags', 'Home'],
                static fn (F $shop): F => $shop->figures(12, 0, 0, true),
            ],
            'a CMS page, which is never judged' => [
                true,
                ['k' => 'cms', 'id' => 'contact'],
                ['Contact us', 'Home'],
                $empty,
            ],
        ];
    }

    /**
     * @param array<string,mixed> $link
     * @param list<string> $titles
     * @param \Closure(F): F $figures
     */
    #[DataProvider('emptyCategories')]
    public function testAnItemToACategoryWithNothingToBuyFollowsTheSettingWithItsPanel(
        bool $leaveOut,
        array $link,
        array $titles,
        \Closure $figures
    ): void {
        $shop = $figures((new F())->category(12, F::ROOT, 'Bags')->page('contact', 'Contact us'))
            ->block(new BlockKindFake('note', [], [], static fn (PartInterface $part): WrittenBlockInterface
                => (new WrittenFactoryFake())->block($part->getId(), $part->getId(), 'note', 'A note')));
        $shop->config->leavesOutEmpty = $leaveOut;
        $item = ['id' => 'i_x', 'k' => 'item', 'link' => $link, 'sub' => 'mega', 'kids' => [
            ['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [['id' => 'b_1', 'k' => 'note']]],
        ]];

        $menu = $shop->write([$item, self::HOME]);

        self::assertSame($titles, F::titles($menu->getEntries()));
        if (count($titles) === 2) {
            self::assertSame('panel', $menu->getEntries()[0]->getSubmenu()?->getKind());
        }
    }

    public function testAnItemThatLinksToACategoryLeftOutOfMenusIsStillShown(): void
    {
        $shop = (new F())->category(12, F::ROOT, 'Bags', true, false)->stocked(12);
        $shop->config->respectsIncludeInMenu = true;

        $entries = $shop->write([['id' => 'i_bags', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 12]]])
            ->getEntries();

        self::assertSame(['Bags'], F::titles($entries));
    }
}
