<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CategoryReaderFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use PHPUnit\Framework\TestCase;

/**
 * How much work a file can make the shop do: a thing is looked up once however often the file names it, and an
 * import builds a tree again only a few times for the addresses its fields refuse
 */
class ImportBoundsTest extends TestCase
{
    private const HOME = ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']];

    public function testAThingTheFileNamesManyTimesIsLookedUpOnce(): void
    {
        $categories = new CategoryReaderFake(
            [new CategoryFact(12, 3, 'Bags', 'https://shop.test/de/women/bags.html', true, true, '')],
            [12 => 'women/bags'],
            [12 => '/women/bags.html']
        );
        $fixture = new F([], [], [], 'https://staging.example.com/de/', $categories);

        $preview = $fixture->import()->preview(F::file([F::menu([
            self::item('i_a', 'A', 'women/bags'),
            self::item('i_b', 'B', 'women/outlet'),
            self::item('i_c', 'C', 'women/bags'),
            self::item('i_d', 'D', 'women/outlet'),
        ])]));

        self::assertSame(
            [
                [[4, 2]],
                [['Main menu › B', 'Main menu › D']],
                ['women/bags', 'women/outlet'],
            ],
            [
                array_map(
                    static fn (ImportedMenuInterface $menu): array => [$menu->getLinks(), $menu->getLinksFound()],
                    $preview->getMenus()
                ),
                array_map(
                    static fn (MissingLinkInterface $link): array => $link->getUsedIn(),
                    $preview->getMissingLinks()
                ),
                $categories->pathsAsked,
            ]
        );
    }

    public function testPastTheBoundEveryAddressStillKeptInTheTreeIsLeftOutAndTheTreeStillReads(): void
    {
        $fixture = new F([new BlockKindFake('filter', ['cat'], [], null, [], ['cat' => ['cat', 'root']])]);
        $filters = array_map(
            static fn (int $index): array => [
                'id' => 'b_filter_' . $index,
                'k' => 'filter',
                'cat' => self::category('women/outlet-' . $index),
            ],
            range(0, ExportFormat::MAX_KEEP_ROUNDS + 1)
        );
        $links = ['id' => 'b_links', 'k' => 'links', 'kids' => [
            ['id' => 'l_bags', 'k' => 'link', 'link' => ['k' => 'cat', 'path' => 'women/bags', 'address' => '/b']],
        ]];
        $file = F::file([F::menu([
            self::panel([...$filters, $links]),
            ['id' => 'i_sale', 'k' => 'item', 'link' => self::category('women/sale')],
            self::HOME,
        ])]);
        $import = $fixture->import();
        $choices = [];
        foreach ($import->preview($file)->getMissingLinks() as $link) {
            $choices[$link->getKey()] = MissingLinkChoice::KeepAddress;
        }

        $import->import($file, $choices, 'admin');

        self::assertEquals(
            [[
                self::panel([['id' => 'b_links', 'k' => 'links', 'kids' => [
                    ['id' => 'l_bags', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => 12]],
                ]]]),
                self::HOME,
            ]],
            $fixture->drafts()
        );
    }

    /**
     * An item with a title, linking to a category by its path
     *
     * @return array<string, mixed>
     */
    private static function item(string $id, string $title, string $path): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => self::category($path)];
    }

    /**
     * A reference to a category by its path, with the address the shop it came from serves it at
     *
     * @return array<string, string>
     */
    private static function category(string $path): array
    {
        return ['k' => 'cat', 'path' => $path, 'address' => '/' . $path . '.html'];
    }

    /**
     * An item that links nowhere, with a panel of one column holding these blocks
     *
     * @param list<array<string,mixed>> $blocks
     * @return array<string, mixed>
     */
    private static function panel(array $blocks): array
    {
        return ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'none'], 'sub' => 'mega', 'kids' => [
            ['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => $blocks],
        ]];
    }
}
