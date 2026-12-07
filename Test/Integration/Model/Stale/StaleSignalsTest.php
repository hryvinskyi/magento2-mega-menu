<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Stale;

use Hryvinskyi\Clock\Test\Integration\Fixture\FixedUtcTime;
use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Cms\Test\Fixture\Block as BlockFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Registry;
use Magento\Store\Test\Fixture\Group as GroupFixture;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\Store\Test\Fixture\Website as WebsiteFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * What makes the written menus stale is marked in the request that changed it, and nothing more is done there; the
 * module's own settings also purge at once the pages of the store views they were saved for
 */
#[DbIsolation(true)]
class StaleSignalsTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const CACHED_DEFAULT = 'mega_menu_test_signals_default_page';
    private const CACHED_OTHER = 'mega_menu_test_signals_other_page';

    protected function setUp(): void
    {
        ScheduledJobs::forgetMarks();
    }

    protected function tearDown(): void
    {
        foreach ([self::CACHED_DEFAULT, self::CACHED_OTHER] as $id) {
            Objects::get(CacheInterface::class)->remove($id);
        }
    }

    /**
     * A pass names its work after the reason marked first, so the instant a reason was first marked stays as it was
     * however often the reason is marked again
     */
    public function testAReasonMarkedAgainIsStillTheOneMarkedFirst(): void
    {
        $clock = FixedUtcTime::setTo('2026-12-01 10:00:00');
        try {
            Objects::create(StaleMarksInterface::class)->mark('catalogue');
            FixedUtcTime::setTo('2026-12-01 11:00:00');
            Objects::create(StaleMarksInterface::class)->mark('nightly');
            FixedUtcTime::setTo('2026-12-01 12:00:00');
            Objects::create(StaleMarksInterface::class)->mark('catalogue');
        } finally {
            $clock->restore();
        }

        self::assertSame(['catalogue' => 2, 'nightly' => 1], Objects::get(StaleMarksInterface::class)->read());
    }

    public function testAPassTakesAwayOnlyTheMarksThatStillHaveTheCounterItRead(): void
    {
        $marks = Objects::get(StaleMarksInterface::class);
        $marks->mark('catalogue');
        $marks->mark('nightly');
        $read = $marks->read();
        $marks->mark('catalogue');

        $marks->remove($read);

        self::assertSame(['catalogue'], array_keys($marks->read()));
    }

    #[
        DataFixture(CategoryFixture::class, as: 'parent'),
        DataFixture(CategoryFixture::class, as: 'moved'),
        DataFixture(CategoryFixture::class, as: 'deleted'),
    ]
    public function testMovingOrDeletingACategoryAndSavingOrDeletingACmsPageOrBlockMarkTheCatalogue(): void
    {
        $page = Objects::get(PageFixture::class);
        $block = Objects::get(BlockFixture::class);
        $saved = [];
        $marked = [];
        foreach ([
            'a category moved' => function (): void {
                $category = Objects::get(CategoryRepositoryInterface::class)->get($this->id('moved'), 0);
                self::assertInstanceOf(Category::class, $category);
                $category->move($this->id('parent'), null);
            },
            'a category deleted' => function (): void {
                $this->secure(fn () => Objects::get(CategoryRepositoryInterface::class)->deleteByIdentifier(
                    $this->id('deleted')
                ));
            },
            'a CMS page saved' => function () use ($page, &$saved): void {
                $saved['page'] = $page->apply([]);
            },
            'a CMS page deleted' => function () use ($page, &$saved): void {
                self::assertInstanceOf(DataObject::class, $saved['page']);
                $page->revert($saved['page']);
            },
            'a CMS block saved' => function () use ($block, &$saved): void {
                $saved['block'] = $block->apply([]);
            },
            'a CMS block deleted' => function () use ($block, &$saved): void {
                self::assertInstanceOf(DataObject::class, $saved['block']);
                $block->revert($saved['block']);
            },
        ] as $change => $make) {
            $before = $this->catalogueCounter();
            $make();
            $marked[$change] = $this->catalogueCounter() > $before;
        }

        self::assertSame(
            [
                'a category moved' => true,
                'a category deleted' => true,
                'a CMS page saved' => true,
                'a CMS page deleted' => true,
                'a CMS block saved' => true,
                'a CMS block deleted' => true,
            ],
            $marked
        );
    }

    public function testSavingASectionTheWrittenMenusDependOnMarksThemStale(): void
    {
        $marked = [];
        foreach ([
            'catalog' => 'catalog/seo/category_url_suffix',
            'cataloginventory' => 'cataloginventory/options/show_out_of_stock',
            'web' => 'web/secure/base_url',
        ] as $section => $path) {
            ScheduledJobs::forgetMarks();
            $this->settingsSaved($section, '', [$path]);
            $marked[$section] = array_keys(ScheduledJobs::marks());
        }

        self::assertSame(
            ['catalog' => ['settings'], 'cataloginventory' => ['settings'], 'web' => ['settings']],
            $marked
        );
    }

    #[
        DataFixtureBeforeTransaction(WebsiteFixture::class, as: 'website'),
        DataFixtureBeforeTransaction(GroupFixture::class, ['website_id' => '$website.id$'], as: 'group'),
        DataFixtureBeforeTransaction(StoreFixture::class, ['store_group_id' => '$group.id$'], as: 'store'),
    ]
    public function testSavingTheModulesSettingsForAWebsitePurgesThePagesOfItsStoreViewsOnlyAndLeavesTheMenus(): void
    {
        $menu = Menus::stored('mega-menu-signals-test', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_a']));
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
        $versions = $this->versions($menu->getId());
        $tags = Objects::get(MenuCacheTagsInterface::class);
        $this->cache(self::CACHED_DEFAULT, $tags->ofHeader(self::DEFAULT_STORE_VIEW));
        $this->cache(self::CACHED_OTHER, $tags->ofHeader($this->id('store')));

        $this->settingsSaved(
            'hryvinskyi_mega_menu',
            (string)$this->id('website'),
            ['hryvinskyi_mega_menu/general/enabled']
        );

        self::assertSame(
            ['kept', false, ['settings'], $versions],
            [
                $this->cached(self::CACHED_DEFAULT),
                $this->cached(self::CACHED_OTHER),
                array_keys(ScheduledJobs::marks()),
                $this->versions($menu->getId()),
            ]
        );
    }

    /**
     * Announce a saved section of the configuration the way the platform's configuration does after saving it
     *
     * @param list<string> $changedPaths
     */
    private function settingsSaved(string $section, string $websiteId, array $changedPaths): void
    {
        Objects::get(ManagerInterface::class)->dispatch(
            'admin_system_config_changed_section_' . $section,
            ['website' => $websiteId, 'store' => '', 'changed_paths' => $changedPaths]
        );
    }

    private function secure(\Closure $work): void
    {
        $registry = Objects::get(Registry::class);
        $registry->register('isSecureArea', true, true);
        try {
            $work();
        } finally {
            $registry->unregister('isSecureArea');
        }
    }

    private function catalogueCounter(): int
    {
        return Objects::get(StaleMarksInterface::class)->read()['catalogue'] ?? 0;
    }

    /**
     * @return list<array{int, string, int|null, string|null}>
     */
    private function versions(int $menuId): array
    {
        return array_map(
            static fn (VersionInterface $version): array => [
                $version->getId(),
                $version->getKind(),
                $version->getNumber(),
                $version->getLiveFrom(),
            ],
            Menus::versions()->listOf($menuId)
        );
    }

    private function cache(string $id, string $tag): void
    {
        Objects::get(CacheInterface::class)->save('kept', $id, [$tag, Block::CACHE_TAG]);
    }

    private function cached(string $id): mixed
    {
        return Objects::get(CacheInterface::class)->load($id);
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
