<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A category group over Bags, as the screen that edits it reads it: every subcategory the group considers, in the
 * catalogue's order, under the title it will print, and the one rule that leaves each of the rest out
 *
 * The shop: Women and Bags in the bar, and below Bags the five subcategories Totes, Clutches, Backpacks (nothing to
 * buy), Hidden (left out of menus by the catalogue) and Scarves. An item of the bar links to Totes.
 */
class CategoryGroupViewTest extends TestCase
{
    private const MENU = F::MENU;
    private const GROUP = 'g_bags';
    private const BAGS = 11;
    private const TOTES = 20;
    private const CLUTCHES = 21;
    private const BACKPACKS = 22;
    private const HIDDEN = 23;
    private const SCARVES = 24;

    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->category(self::BAGS, F::ROOT, 'Bags')->stocked(self::BAGS)
            ->category(self::TOTES, self::BAGS, 'Totes')->stocked(self::TOTES)
            ->category(self::CLUTCHES, self::BAGS, 'Clutches')->stocked(self::CLUTCHES)
            ->category(self::BACKPACKS, self::BAGS, 'Backpacks')->figures(self::BACKPACKS, 0, 0, false)
            ->category(self::HIDDEN, self::BAGS, 'Hidden', true, false)->stocked(self::HIDDEN)
            ->category(self::SCARVES, self::BAGS, 'Scarves')->stocked(self::SCARVES);
    }

    /**
     * The bar: an item linking to Totes, and the group over Bags with the fields given
     *
     * @param array<string,mixed> $fields
     * @return list<array<array-key,mixed>>
     */
    private static function bar(array $fields): array
    {
        return [
            ['id' => 'i_totes', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => self::TOTES]],
            ['id' => self::GROUP, 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => self::BAGS]] + $fields,
        ];
    }

    /**
     * The subcategories the group considers with the rule that leaves each out, empty for one it prints
     *
     * @param array<string,mixed> $fields the group's own fields
     * @return array<int,string>
     */
    private function reasons(array $fields): array
    {
        $reasons = [];
        foreach ($this->view($fields) as $entry) {
            $reason = $entry->getLeftOutBy();
            $reasons[$entry->getCategoryId()] = $reason === null ? '' : $reason->value;
        }

        return $reasons;
    }

    /**
     * The group's view in the store view the shop writes for
     *
     * @param array<string,mixed> $fields the group's own fields
     * @return list<CategoryGroupEntryInterface>
     */
    private function view(array $fields): array
    {
        return $this->shop()->groupEditing(self::bar($fields))['view']
            ->of(self::MENU, self::GROUP, F::STORE);
    }

    /**
     * One row per rule that leaves a subcategory out, each naming the rule it alone brings about
     *
     * @return array<string, array{array<string,mixed>, array<int,string>}>
     */
    public static function leavingOut(): array
    {
        return [
            'a category the catalogue leaves out of menus' => [
                [],
                [
                    self::TOTES => '',
                    self::CLUTCHES => '',
                    self::BACKPACKS => '',
                    self::HIDDEN => 'notInMenus',
                    self::SCARVES => '',
                ],
            ],
            'a category with nothing to buy, in a group that leaves those out' => [
                ['hideEmpty' => true],
                [
                    self::TOTES => '',
                    self::CLUTCHES => '',
                    self::BACKPACKS => 'nothingToBuy',
                    self::HIDDEN => 'notInMenus',
                    self::SCARVES => '',
                ],
            ],
            'a category the group itself marks as left out' => [
                ['ov' => [['cat' => ['k' => 'cat', 'id' => self::SCARVES], 'hide' => true]]],
                [
                    self::TOTES => '',
                    self::CLUTCHES => '',
                    self::BACKPACKS => '',
                    self::HIDDEN => 'notInMenus',
                    self::SCARVES => 'leftOutByHand',
                ],
            ],
            'a category with an item of its own in the bar, in a group of the rest' => [
                ['rest' => true],
                [
                    self::TOTES => 'hasItemOfItsOwn',
                    self::CLUTCHES => '',
                    self::BACKPACKS => '',
                    self::HIDDEN => 'notInMenus',
                    self::SCARVES => '',
                ],
            ],
            'the categories beyond the number the group shows at most' => [
                ['max' => 2],
                [
                    self::TOTES => '',
                    self::CLUTCHES => '',
                    self::BACKPACKS => 'beyondTheLimit',
                    self::HIDDEN => 'notInMenus',
                    self::SCARVES => 'beyondTheLimit',
                ],
            ],
        ];
    }

    /**
     * @param array<string,mixed> $fields
     * @param array<int,string> $expected
     */
    #[DataProvider('leavingOut')]
    public function testTheViewNamesTheRuleThatLeavesEachSubcategoryOut(array $fields, array $expected): void
    {
        self::assertSame($expected, $this->reasons($fields));
    }

    public function testASubcategoryWithATitleOfItsOwnIsShownUnderItWhileTheRestKeepTheCataloguesNames(): void
    {
        $entries = $this->view([
            'ov' => [[
                'cat' => ['k' => 'cat', 'id' => self::CLUTCHES],
                't' => ['*' => 'Clutch bags', 'de' => 'Clutches of this shop'],
                'badge' => 'New',
            ]],
        ]);

        self::assertSame(
            [
                [self::TOTES, 'Totes', '', ''],
                [self::CLUTCHES, 'Clutches of this shop', 'Clutches of this shop', 'New'],
                [self::BACKPACKS, 'Backpacks', '', ''],
                [self::HIDDEN, 'Hidden', '', ''],
                [self::SCARVES, 'Scarves', '', ''],
            ],
            array_map(
                static fn (CategoryGroupEntryInterface $entry): array => [
                    $entry->getCategoryId(),
                    $entry->getTitle(),
                    $entry->getOwnTitle(),
                    $entry->getBadge(),
                ],
                $entries
            )
        );
    }
}
