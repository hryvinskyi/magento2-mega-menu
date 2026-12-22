<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\Management\DeleteMenu;
use Hryvinskyi\MegaMenu\Model\Written\WrittenHeadsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuWriterInterface;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Deleting a menu that is live in a header frees that header, removes its written menus, purges the store view's
 * pages and whatever printed the menu, and tells the listeners once the deletion is committed
 */
#[DbIsolation(false)]
class MenuDeletionTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const CODE = 'mega-menu-deletion-test';
    private const CACHED_PAGE = 'mega_menu_test_page_of_the_default_store_view';
    private const CACHED_BAR = 'mega_menu_test_bar_of_the_deleted_menu';
    private const LONG_AGO = '2000-01-01 00:00:00';

    protected function tearDown(): void
    {
        Objects::get(CacheInterface::class)->remove(self::CACHED_PAGE);
        Objects::get(CacheInterface::class)->remove(self::CACHED_BAR);
        try {
            Menus::deletion()->delete(Menus::repository()->getByCode(self::CODE)->getId());
        } catch (NoSuchEntityException) {
            return;
        }
    }

    public function testDeletingALiveHeaderMenuRemovesItsVersionsAndWrittenMenusFreesTheHeaderAndPurgesItsPages(): void
    {
        $menu = Menus::stored(self::CODE, 'Main menu', [self::DEFAULT_STORE_VIEW]);
        Menus::versionStore()->insertRegular(
            $menu->getId(),
            1,
            Menus::parser()->print(Menus::tree(['i_live'])),
            Menus::design(),
            self::LONG_AGO,
            self::LONG_AGO,
            'admin',
            ''
        );
        Objects::get(HeaderSlotsInterface::class)->assign($menu->getId(), [self::DEFAULT_STORE_VIEW]);
        Objects::get(MenuWriterInterface::class)->write($menu->getId(), self::DEFAULT_STORE_VIEW);
        $cache = Objects::get(CacheInterface::class);
        $cache->save(
            '<nav>the bar</nav>',
            self::CACHED_BAR,
            [Objects::get(MenuCacheTagsInterface::class)->ofMenu($menu->getId()), Block::CACHE_TAG]
        );
        $cache->save(
            '<nav>the page</nav>',
            self::CACHED_PAGE,
            [Objects::get(MenuCacheTagsInterface::class)->ofHeader(self::DEFAULT_STORE_VIEW), Block::CACHE_TAG]
        );
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));
        $seenByTheListener = [];
        $events->listen(LiveChanges::EVENT, function () use (&$seenByTheListener): void {
            $connection = Objects::get(ResourceConnection::class)->getConnection();
            $seenByTheListener = [
                'open transactions' => $connection->getTransactionLevel(),
                'header' => Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
            ];
        });
        $deleting = Objects::create(
            DeleteMenu::class,
            ['changes' => Objects::create(LiveChanges::class, ['eventManager' => $events])]
        );

        Objects::create(MenuManagementInterface::class, ['deleting' => $deleting])->delete($menu->getId(), 'admin');

        self::assertSame(
            [
                [],
                null,
                false,
                false,
                null,
                [['menu_id' => $menu->getId(), 'reason' => 'deleted', 'store_ids' => [self::DEFAULT_STORE_VIEW]]],
                ['open transactions' => 0, 'header' => null],
            ],
            [
                Menus::versionStore()->listOf($menu->getId()),
                Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
                $cache->load(self::CACHED_PAGE),
                $cache->load(self::CACHED_BAR),
                Objects::get(WrittenHeadsInterface::class)->head($menu->getId(), self::DEFAULT_STORE_VIEW),
                $events->dataOf(LiveChanges::EVENT),
                $seenByTheListener,
            ]
        );
    }
}
