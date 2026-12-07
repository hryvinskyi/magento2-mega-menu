<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The export file of menus: its first member, and every reference written in the form another shop reads
 */
class MenuExportTest extends TestCase
{
    public function testTheFileStartsWithItsFormatAndWritesEveryReferenceOfTheTreeAndTheChangesPortably(): void
    {
        $export = self::fixture()->export()->export([7]);
        $document = json_decode($export, true);

        self::assertIsArray($document);
        self::assertSame(
            [
                ['mega_menu_export', 'shop', 'exported_at', 'menus'],
                [1, 'staging.example.com', '2026-12-04 10:00:00'],
                [
                    ['id' => 'i_bags', 'k' => 'item', 't' => ['*' => 'Bags'],
                        'link' => ['k' => 'cat', 'path' => 'women/bags', 'address' => '/women/bags.html']],
                    ['id' => 'i_contact', 'k' => 'item',
                        'link' => ['k' => 'cms', 'id' => 'contact', 'address' => '/contact']],
                    ['id' => 'i_sale', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/sale']],
                ],
                [[
                    'name' => 'Black Friday',
                    'starts_at' => '2026-11-27 00:00:00',
                    'ends_at' => '2026-11-30 23:59:59',
                    'changes' => [[
                        'op' => 'set',
                        'id' => 'i_sale',
                        'link' => ['k' => 'cat', 'path' => 'women/bags', 'address' => '/women/bags.html'],
                    ]],
                ]],
            ],
            [
                array_keys($document),
                [$document['mega_menu_export'], $document['shop'], $document['exported_at']],
                self::member($document, 'menus', 0, 'regular', 'kids'),
                self::member($document, 'menus', 0, 'campaigns'),
            ]
        );
    }

    /**
     * @return array<string, array{list<int>, string}>
     */
    public static function names(): array
    {
        return [
            'one menu' => [[7], 'main-menu-staging-example-com.json'],
            'several menus' => [[7, 8], 'mega-menu-staging-example-com.json'],
        ];
    }

    /**
     * @param list<int> $menuIds
     */
    #[DataProvider('names')]
    public function testTheFileIsNamedForTheMenuOrForSeveralAndForTheShop(array $menuIds, string $name): void
    {
        self::assertSame($name, self::fixture()->export()->fileName($menuIds));
    }

    private static function fixture(): F
    {
        return new F(
            [],
            [self::menu(7, 'main-menu', 'Main menu'), self::menu(8, 'footer-menu', 'Footer menu')],
            [
                (new MenuFactoryFake())->version(
                    1,
                    7,
                    VersionInterface::KIND_REGULAR,
                    1,
                    '',
                    TreeFixture::menu([
                        ['id' => 'i_bags', 'k' => 'item', 't' => ['*' => 'Bags'], 'link' => ['k' => 'cat', 'id' => 12]],
                        ['id' => 'i_contact', 'k' => 'item', 'link' => ['k' => 'cms', 'id' => 'contact']],
                        ['id' => 'i_sale', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/sale']],
                    ]),
                    null,
                    '2026-12-01 00:00:00',
                    null,
                    null,
                    '2026-12-01 00:00:00',
                    'admin',
                    ''
                ),
                (new MenuFactoryFake())->version(
                    2,
                    7,
                    VersionInterface::KIND_CAMPAIGN,
                    null,
                    'Black Friday',
                    null,
                    '[{"op":"set","id":"i_sale","link":{"k":"cat","id":12}}]',
                    null,
                    '2026-11-27 00:00:00',
                    '2026-11-30 23:59:59',
                    '2026-12-01 00:00:00',
                    'admin',
                    ''
                ),
            ],
            'https://staging.example.com/de/'
        );
    }

    private static function menu(int $id, string $code, string $name): MenuInterface
    {
        return (new MenuFactoryFake())->menu(
            $id,
            $code,
            $name,
            MenuInterface::PLACE_HEADER,
            [1],
            (new MenuDesignReader(new MenuFactoryFake()))->defaults(),
            '2026-12-01 00:00:00',
            'admin'
        );
    }

    /**
     * The member of a decoded document at a place, null when the document has none there
     */
    private static function member(mixed $value, int|string ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }
}
