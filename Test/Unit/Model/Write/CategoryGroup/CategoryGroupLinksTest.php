<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\NewPartInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\TestCase;

/**
 * A category group turned into links of its own: the links it becomes, and where it is refused
 *
 * The shop: Bags with the subcategories Totes, Clutches (a title of its own and a badge in this menu), Backpacks
 * (nothing to buy) and Scarves (marked as left out). The group stands in a column of a panel, which is the only
 * place a block of links may stand.
 */
class CategoryGroupLinksTest extends TestCase
{
    private const MENU = F::MENU;
    private const GROUP = 'g_bags';
    private const BAGS = 11;
    private const TOTES = 20;
    private const CLUTCHES = 21;
    private const BACKPACKS = 22;
    private const SCARVES = 24;

    private function shop(): F
    {
        return (new F())
            ->category(self::BAGS, F::ROOT, 'Bags')->stocked(self::BAGS)
            ->category(self::TOTES, self::BAGS, 'Totes')->stocked(self::TOTES)
            ->category(self::CLUTCHES, self::BAGS, 'Clutches')->stocked(self::CLUTCHES)
            ->category(self::BACKPACKS, self::BAGS, 'Backpacks')->figures(self::BACKPACKS, 0, 0, false)
            ->category(self::SCARVES, self::BAGS, 'Scarves')->stocked(self::SCARVES);
    }

    /**
     * The group as these tests give it: a heading, a title and a badge for Clutches, Scarves left out, and
     * categories with nothing to buy left out
     *
     * @return array<string,mixed>
     */
    private static function group(): array
    {
        return [
            'id' => self::GROUP,
            'k' => 'cats',
            'root' => ['k' => 'cat', 'id' => self::BAGS],
            't' => ['*' => 'By style'],
            'hideEmpty' => true,
            'ov' => [
                [
                    'cat' => ['k' => 'cat', 'id' => self::CLUTCHES],
                    't' => ['*' => 'Clutch bags', 'de' => 'Clutches of this shop'],
                    'badge' => 'New',
                ],
                ['cat' => ['k' => 'cat', 'id' => self::SCARVES], 'hide' => true],
            ],
        ];
    }

    /**
     * The bar with the group inside a column of a panel
     *
     * @return list<array<array-key,mixed>>
     */
    private static function inAColumn(): array
    {
        return [[
            'id' => 'i_bar',
            'k' => 'item',
            'link' => ['k' => 'none'],
            'sub' => 'mega',
            'kids' => [['id' => 'c1', 'k' => 'col', 'w' => 12, 'kids' => [self::group()]]],
        ]];
    }

    /**
     * The links the group of a bar whose parts are these becomes
     *
     * @param list<array<array-key,mixed>> $kids
     * @return NewPartInterface
     */
    private function links(array $kids): NewPartInterface
    {
        return $this->shop()->groupEditing($kids)['links']->linksOf(self::MENU, self::GROUP, F::STORE);
    }

    /**
     * A part in the stored form, under the identifier given; the parts inside it under that identifier and a number
     *
     * @param NewPartInterface $part
     * @param string $id
     * @return array<string,mixed>
     */
    private static function stored(NewPartInterface $part, string $id): array
    {
        $parts = [];
        foreach ($part->getParts() as $index => $inside) {
            $parts[] = self::stored($inside, sprintf('%s_%d', $id, $index));
        }

        return ['id' => $id, 'k' => $part->getKind()] + $part->getValues() + ['kids' => $parts];
    }

    public function testTheGroupBecomesALinkPerSubcategoryItPrintsCarryingItsHeading(): void
    {
        $links = $this->links(self::inAColumn());

        self::assertSame(
            [
                'links',
                ['t' => ['*' => 'By style']],
                [
                    ['link', ['link' => ['k' => 'cat', 'id' => self::TOTES]]],
                    [
                        'link',
                        [
                            't' => ['*' => 'Clutch bags', 'de' => 'Clutches of this shop'],
                            'link' => ['k' => 'cat', 'id' => self::CLUTCHES],
                            'badge' => 'New',
                        ],
                    ],
                ],
            ],
            [
                $links->getKind(),
                $links->getValues(),
                array_map(
                    static fn (NewPartInterface $link): array => [$link->getKind(), $link->getValues()],
                    $links->getParts()
                ),
            ]
        );
    }

    public function testTheLinksAGroupBecomesAreAPartTheEngineReads(): void
    {
        $shop = $this->shop();
        $links = $shop->groupEditing(self::inAColumn())['links']->linksOf(self::MENU, self::GROUP, F::STORE);

        $tree = TreeFixture::parserOver(TreeFixture::partKindsOver($shop->blockKinds()))->parse(TreeFixture::menu([[
            'id' => 'i_bar',
            'k' => 'item',
            'link' => ['k' => 'none'],
            'sub' => 'mega',
            'kids' => [['id' => 'c1', 'k' => 'col', 'w' => 12, 'kids' => [self::stored($links, 'b1')]]],
        ]]));

        self::assertSame(
            ['links', ['link', 'link']],
            [
                $tree->getParts()[0]->getChildren()[0]->getChildren()[0]->getKind(),
                array_map(
                    static fn (\Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface $part): string => $part->getKind(),
                    $tree->getParts()[0]->getChildren()[0]->getChildren()[0]->getChildren()
                ),
            ]
        );
    }

    public function testAGroupThatDoesNotStandInAColumnIsNotTurnedIntoLinks(): void
    {
        $this->expectException(InvalidTreeException::class);

        $this->links([self::group()]);
    }
}
