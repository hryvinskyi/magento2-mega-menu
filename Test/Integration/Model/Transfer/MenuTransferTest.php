<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Transfer;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuExportInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuImportInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\CampaignChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionLifecycleInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Registry;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Menus carried to another shop through the real reference kinds, catalogue, CMS pages and menu tables
 */
#[DbIsolation(true)]
class MenuTransferTest extends TestCase
{
    #[
        DataFixture(CategoryFixture::class, ['name' => 'Women', 'url_key' => 'mm-tr-women'], as: 'women'),
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Coats', 'url_key' => 'mm-tr-coats', 'parent_id' => '$women.id$'],
            as: 'coats'
        ),
        DataFixture(PageFixture::class, ['identifier' => 'mm-tr-care', 'title' => 'Care']),
    ]
    public function testAnExportWritesCategoriesByTheirPathAndPagesByTheirIdentifierAndLeavesTheDraftBehind(): void
    {
        $women = $this->id('women');
        $live = Menus::design(['align' => 'left', 'hl' => '#2f5d50']);
        $menu = Menus::stored(
            'mm-tr-menu',
            'Main menu',
            [],
            Menus::tree(['i_draft_only']),
            Menus::design(['hl' => '#7a4b1f'])
        );
        $this->publish($menu->getId(), [
            ['id' => 'i_coats', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $this->id('coats')]],
            ['id' => 'i_care', 'k' => 'item', 'link' => ['k' => 'cms', 'id' => 'mm-tr-care']],
            ['id' => 'g_women', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => $women]],
        ], $live);
        Menus::versionStore()->insertCampaign(
            $menu->getId(),
            'Black Friday',
            '[{"op":"set","id":"i_coats","t":{"*":"Black Friday"}}]',
            '2026-11-27 00:00:00',
            '2026-11-30 23:59:59',
            '2026-11-01 00:00:00',
            'admin'
        );

        $file = Objects::get(MenuExportInterface::class)->export([$menu->getId()]);
        $document = json_decode($file, true);

        self::assertIsArray($document);
        self::assertSame(
            [
                'mega_menu_export',
                1,
                ['mm-tr-menu', 'Main menu', 'header', $live->toArray()],
                [
                    ['id' => 'i_coats', 'k' => 'item', 'link' => [
                        'k' => 'cat',
                        'path' => 'mm-tr-women/mm-tr-coats',
                        'address' => '/mm-tr-women/mm-tr-coats' . $this->suffix(),
                    ]],
                    ['id' => 'i_care', 'k' => 'item', 'link' => [
                        'k' => 'cms',
                        'id' => 'mm-tr-care',
                        'address' => '/mm-tr-care',
                    ]],
                    ['id' => 'g_women', 'k' => 'cats', 'root' => [
                        'k' => 'cat',
                        'path' => 'mm-tr-women',
                        'address' => '/mm-tr-women' . $this->suffix(),
                    ]],
                ],
                [[
                    'name' => 'Black Friday',
                    'starts_at' => '2026-11-27 00:00:00',
                    'ends_at' => '2026-11-30 23:59:59',
                    'changes' => [['op' => 'set', 'id' => 'i_coats', 't' => ['*' => 'Black Friday']]],
                ]],
                false,
            ],
            [
                array_key_first($document),
                $document['mega_menu_export'],
                [
                    self::member($document, 'menus', 0, 'code'),
                    self::member($document, 'menus', 0, 'name'),
                    self::member($document, 'menus', 0, 'place'),
                    self::member($document, 'menus', 0, 'design'),
                ],
                self::member($document, 'menus', 0, 'regular', 'kids'),
                self::member($document, 'menus', 0, 'campaigns'),
                str_contains($file, 'i_draft_only'),
            ]
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Women', 'url_key' => 'mm-tr-women'], as: 'women'),
        DataFixture(PageFixture::class, ['identifier' => 'mm-tr-care', 'title' => 'Care']),
    ]
    public function testAPreviewWritesNothingAndCountsTheLinksThisShopHas(): void
    {
        $before = $this->rowCounts();

        $preview = Objects::get(MenuImportInterface::class)->preview($this->file([
            ['id' => 'i_women', 'k' => 'item', 't' => ['*' => 'Women'], 'link' => self::category('mm-tr-women'),
                'sub' => 'mega', 'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [[
                    'id' => 'b_care', 'k' => 'links', 't' => ['*' => 'Looking after it'], 'kids' => [
                        ['id' => 'l_care', 'k' => 'link', 'link' => self::page('mm-tr-care', '/mm-tr-care')],
                        ['id' => 'l_outlet', 'k' => 'link', 't' => ['*' => 'Outlet'],
                            'link' => self::category('mm-tr-outlet')],
                    ],
                ]]]]],
            ['id' => 'i_outlet', 'k' => 'item', 't' => ['*' => 'Outlet'], 'link' => self::category('mm-tr-outlet')],
            ['id' => 'i_sale', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/sale']],
        ]));

        self::assertSame(
            [
                [['Main menu', 'mm-tr-menu', ['Regular menu', 'Black Friday'], 3, 1, 4, 2]],
                [[
                    'cat:mm-tr-outlet',
                    ['Women › Looking after it › “Outlet”', 'Outlet'],
                    '/mm-tr-outlet.html',
                ]],
                $before,
            ],
            [
                array_map(
                    static fn (ImportedMenuInterface $menu): array => [
                        $menu->getName(),
                        $menu->getCode(),
                        $menu->getVersionNames(),
                        $menu->getBarItems(),
                        $menu->getBarItemsWithSubmenu(),
                        $menu->getLinks(),
                        $menu->getLinksFound(),
                    ],
                    $preview->getMenus()
                ),
                array_map(
                    static fn (MissingLinkInterface $link): array => [
                        $link->getKey(),
                        $link->getUsedIn(),
                        $link->getAddress(),
                    ],
                    $preview->getMissingLinks()
                ),
                $this->rowCounts(),
            ]
        );
    }

    #[DataFixture(CategoryFixture::class, ['name' => 'Women', 'url_key' => 'mm-tr-women'], as: 'women')]
    public function testAnImportCreatesADraftInNoStoreViewWithItsCampaignAndTheChoicesForMissingLinks(): void
    {
        Menus::stored('mm-tr-menu', 'Main menu', [1]);

        $menus = Objects::get(MenuImportInterface::class)->import(
            $this->file([
                ['id' => 'i_outlet', 'k' => 'item', 'link' => self::category('mm-tr-outlet')],
                ['id' => 'i_look', 'k' => 'item', 'link' => self::page('mm-tr-lookbook-ss27', '/lookbook-ss27')],
                ['id' => 'i_women', 'k' => 'item', 'link' => self::category('mm-tr-women')],
            ]),
            [
                'cat:mm-tr-outlet' => MissingLinkChoice::LeaveOut,
                'cms:mm-tr-lookbook-ss27' => MissingLinkChoice::KeepAddress,
            ],
            'admin'
        );

        self::assertCount(1, $menus);
        $imported = $menus[0]->getMenu();
        self::assertSame(
            [
                [2, 2],
                ['Main menu (imported)', 'mm-tr-menu-2', 'header', [], 'left'],
                [
                    ['id' => 'i_look', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/lookbook-ss27']],
                    ['id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $this->id('women')]],
                ],
                [['Black Friday', '2026-11-27 00:00:00', '2026-11-30 23:59:59']],
                [],
                [],
            ],
            [
                [$menus[0]->getVersions(), $menus[0]->getLinks()],
                [
                    $imported->getName(),
                    $imported->getCode(),
                    $imported->getPlace(),
                    $imported->getStoreIds(),
                    Menus::versions()->draftOf($imported->getId())->getDesign()?->getAlign(),
                ],
                $this->draftKids($imported),
                array_map(
                    static fn (VersionInterface $version): array => [
                        $version->getName(),
                        $version->getStartsAt(),
                        $version->getEndsAt(),
                    ],
                    array_values(array_filter(
                        Menus::versionStore()->listOf($imported->getId()),
                        static fn (VersionInterface $version): bool => $version->getKind()
                            === VersionInterface::KIND_CAMPAIGN
                    ))
                ),
                Menus::versionStore()->regularsOf($imported->getId()),
                Objects::get(HeaderPlacementInterface::class)->storeIdsOf($imported->getId()),
            ]
        );
    }

    public function testAnImportedLinkLandsOnTheCategoryWithTheSameUrlKeyPathWhateverItsId(): void
    {
        $oldWomen = $this->newCategory(['name' => 'Women', 'url_key' => 'mm-tr-women']);
        $oldCoats = $this->newCategory(['name' => 'Coats', 'url_key' => 'mm-tr-coats', 'parent_id' => $oldWomen]);
        $menu = Menus::stored('mm-tr-menu', 'Main menu');
        $this->publish($menu->getId(), [
            ['id' => 'i_coats', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $oldCoats]],
        ]);
        $file = Objects::get(MenuExportInterface::class)->export([$menu->getId()]);
        $this->deleteCategories([$oldCoats, $oldWomen]);
        $newWomen = $this->newCategory(['name' => 'Women', 'url_key' => 'mm-tr-women']);
        $newCoats = $this->newCategory(['name' => 'Coats', 'url_key' => 'mm-tr-coats', 'parent_id' => $newWomen]);

        $menus = Objects::get(MenuImportInterface::class)->import($file, [], 'admin');

        self::assertNotSame($oldCoats, $newCoats);
        self::assertCount(1, $menus);
        self::assertSame(
            [['id' => 'i_coats', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $newCoats]]],
            $this->draftKids($menus[0]->getMenu())
        );
    }

    #[DataFixture(PageFixture::class, ['identifier' => 'mm-tr-care', 'title' => 'Care'])]
    public function testAnImportedCampaignRunsAgainWithItsCmsBlockAndOnlyTheLinksStillAvailable(): void
    {
        $category = $this->newCategory(['name' => 'Outlet', 'url_key' => 'mm-tr-outlet']);
        $clearance = $this->newCategory(['name' => 'Clearance', 'url_key' => 'mm-tr-clearance']);
        $parser = Menus::parser();
        $document = ['v' => 1, 'kids' => [[
            'id' => 'shop', 'k' => 'item', 'link' => ['k' => 'none'], 'sub' => 'mega',
            'kids' => [['id' => 'column', 'k' => 'col', 'w' => 12, 'kids' => []]],
        ]]];
        $regular = $parser->parse((string)json_encode($document));
        $menu = Menus::stored('mm-tr-offers', 'Offers', [], $regular);
        $document['kids'][0]['kids'][0]['kids'] = [
            ['id' => 'promo', 'k' => 'cms', 'ident' => 'mm-tr-promo'],
            ['id' => 'links', 'k' => 'links', 'kids' => [
                ['id' => 'care', 'k' => 'link', 'link' => ['k' => 'cms', 'id' => 'mm-tr-care']],
                ['id' => 'outlet', 'k' => 'link', 'link' => ['k' => 'cat', 'id' => $category]],
            ]],
        ];
        $document['kids'][0]['kids'][] = ['id' => 'offers', 'k' => 'col', 'w' => 6, 'kids' => [
            ['id' => 'specials', 'k' => 'cms', 'ident' => 'mm-tr-specials'],
            ['id' => 'colours', 'k' => 'filter', 'attr' => 'color', 'cat' => ['k' => 'cat', 'id' => $clearance]],
        ]];
        array_unshift(
            $document['kids'],
            ['id' => 'sale', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $category]],
            ['id' => 'last', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => $clearance]]
        );
        $edited = $parser->parse((string)json_encode($document));
        Menus::versions()->saveCampaign(
            $menu->getId(),
            'Sale',
            Objects::get(CampaignChangesInterface::class)->between($regular, $edited),
            '2026-11-27 00:00:00',
            '2026-11-30 23:59:59',
            'admin'
        );
        $file = Objects::get(MenuExportInterface::class)->export([$menu->getId()]);
        $this->deleteCategories([$category, $clearance]);

        $arrived = Objects::get(MenuImportInterface::class)->import(
            $file,
            ['cat:mm-tr-clearance' => MissingLinkChoice::KeepAddress],
            'admin'
        )[0];
        $id = $arrived->getMenu()->getId();
        $campaigns = array_values(array_filter(
            Menus::versions()->listOf($id),
            static fn (VersionInterface $version): bool => $version->getKind() === VersionInterface::KIND_CAMPAIGN
        ));
        self::assertCount(1, $campaigns);
        $copy = Objects::get(VersionLifecycleInterface::class)->copyUndated($campaigns[0]->getId(), 'admin');
        $draft = Menus::versions()->draftOf($id)->getTree();
        self::assertNotNull($draft);
        $tree = Objects::get(TreeChangesInterface::class)->apply($draft, $copy->getChanges());

        array_shift($document['kids']);
        $document['kids'][0]['link'] = ['k' => 'url', 'u' => '/mm-tr-clearance' . $this->suffix()];
        unset($document['kids'][1]['kids'][0]['kids'][1]['kids'][1], $document['kids'][1]['kids'][1]['kids'][1]);
        self::assertSame($parser->print($parser->parse((string)json_encode($document))), $parser->print($tree));
    }

    /**
     * An export file of one menu with a campaign, whose regular tree holds these parts
     *
     * @param list<array<string,mixed>> $kids
     * @return string
     */
    private function file(array $kids): string
    {
        return (string)json_encode([
            'mega_menu_export' => 1,
            'shop' => 'staging.example.com',
            'exported_at' => '2026-11-16 09:30:00',
            'menus' => [[
                'code' => 'mm-tr-menu',
                'name' => 'Main menu',
                'place' => 'header',
                'design' => ['align' => 'left'],
                'regular' => ['v' => 1, 'kids' => $kids],
                'campaigns' => [[
                    'name' => 'Black Friday',
                    'starts_at' => '2026-11-27 00:00:00',
                    'ends_at' => '2026-11-30 23:59:59',
                    'changes' => [['op' => 'set', 'id' => 'i_women', 't' => ['*' => 'Black Friday']]],
                ]],
            ]],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<string, string>
     */
    private static function category(string $path): array
    {
        return ['k' => 'cat', 'path' => $path, 'address' => '/' . $path . '.html'];
    }

    /**
     * @return array<string, string>
     */
    private static function page(string $identifier, string $address): array
    {
        return ['k' => 'cms', 'id' => $identifier, 'address' => $address];
    }

    /**
     * Make a tree the regular version of a menu, in effect since long ago, with the Design given or the defaults
     *
     * @param list<array<string,mixed>> $kids
     */
    private function publish(int $menuId, array $kids, ?MenuDesignInterface $design = null): void
    {
        Menus::versionStore()->insertRegular(
            $menuId,
            1,
            Menus::parser()->print(Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => $kids]))),
            $design ?? Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );
    }

    /**
     * The top-level parts of a menu's draft, as stored
     *
     * @return mixed
     */
    private function draftKids(MenuInterface $menu): mixed
    {
        $draft = Menus::versionStore()->draftOf($menu->getId())?->getTree();
        self::assertNotNull($draft);

        return self::member(json_decode(Menus::parser()->print($draft), true), 'kids');
    }

    /**
     * How many rows each table of menus holds
     *
     * @return array<string, int>
     */
    private function rowCounts(): array
    {
        $resource = Objects::get(ResourceConnection::class);
        $counts = [];
        foreach (['hryvinskyi_mega_menu', 'hryvinskyi_mega_menu_store', 'hryvinskyi_mega_menu_version'] as $table) {
            $connection = $resource->getConnection();
            $counts[$table] = (int)$connection->fetchOne(
                $connection->select()->from($resource->getTableName($table), 'COUNT(*)')
            );
        }

        return $counts;
    }

    /**
     * Delete categories the way the admin does: the platform deletes a category only in its secure area
     *
     * @param list<int> $categoryIds
     */
    private function deleteCategories(array $categoryIds): void
    {
        $registry = Objects::get(Registry::class);
        $registry->register('isSecureArea', true, true);
        try {
            foreach ($categoryIds as $categoryId) {
                Objects::get(CategoryRepositoryInterface::class)->deleteByIdentifier($categoryId);
            }
        } finally {
            $registry->unregister('isSecureArea');
        }
    }

    /**
     * Create a category in the catalogue and answer its id
     *
     * @param array<string,mixed> $data
     */
    private function newCategory(array $data): int
    {
        $category = Objects::get(CategoryFixture::class)->apply($data);
        self::assertInstanceOf(AbstractModel::class, $category);
        $id = $category->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }

    private function suffix(): string
    {
        $suffix = Objects::get(ScopeConfigInterface::class)->getValue(
            'catalog/seo/category_url_suffix',
            ScopeInterface::SCOPE_STORE
        );

        return is_string($suffix) ? $suffix : '';
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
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
