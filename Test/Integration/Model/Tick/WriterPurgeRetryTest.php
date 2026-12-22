<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurger;
use Hryvinskyi\MegaMenu\Model\Cache\PendingPurgesInterface;
use Hryvinskyi\MegaMenu\Model\Cache\WriterPurger;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishingScheduleInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

class WriterPurgeRetryTest extends TestCase
{
    #[DbIsolation(false)]
    public function testAChangedBarIsPurgedOnTheNextTickEvenThoughTheWrittenMenuIsUnchanged(): void
    {
        $objects = Bootstrap::getObjectManager();
        self::assertInstanceOf(ObjectManager::class, $objects);
        $menuId = Menus::creation()->insert(
            'mega-menu-retry-test',
            'Manual menu',
            MenuInterface::PLACE_MANUAL,
            [1],
            Menus::design(),
            $this->bar('Home'),
            'admin'
        );
        try {
            Objects::get(PublishingInterface::class)->publish($menuId, 'admin');
            Menus::versions()->saveDraft($menuId, Menus::content($this->bar('Sale')), 'admin');
            Objects::get(PublishingScheduleInterface::class)->publishAt(
                $menuId,
                new \DateTimeImmutable('2030-06-01 10:00:00 UTC'),
                'admin',
                ''
            );

            $events = new RecordingEventManager(Objects::get(ManagerInterface::class));
            $tag = Objects::get(MenuCacheTagsInterface::class)->ofMenu($menuId);
            $events->listen('clean_cache_by_tags', static function () use ($events): void {
                if (count($events->cleanings()) === 1) {
                    throw new \RuntimeException('Page purge failed.');
                }
            });
            $objects->removeSharedInstance(WriterPurger::class);
            $objects->addSharedInstance(
                Objects::create(CachePurger::class, ['eventManager' => $events]),
                CachePurger::class
            );
            $objects->addSharedInstance(
                Objects::create(LiveChanges::class, ['eventManager' => $events]),
                LiveChanges::class
            );
            ScheduledJobs::at('2030-06-01 10:00:00');
            ScheduledJobs::tick();
            $document = Objects::get(WrittenDocumentsInterface::class)->document($menuId, 1);
            self::assertNotNull($document);
            $written = Objects::get(WrittenMenuCodec::class)->decode($document);
            self::assertSame('Sale', $written->getEntries()[0]->getTitle());
            self::assertSame([[$tag]], $events->cleanings());

            $objects->removeSharedInstance(WriterPurger::class);
            $objects->removeSharedInstance(PendingPurgesInterface::class, true);
            ScheduledJobs::at('2030-06-01 10:01:00');
            ScheduledJobs::tick();
            $afterRetry = $events->cleanings();
            ScheduledJobs::at('2030-06-01 10:02:00');
            ScheduledJobs::tick();
            self::assertSame([[$tag], [$tag]], $afterRetry);
            self::assertSame([[$tag], [$tag]], $events->cleanings());
            self::assertSame(
                [['menu_id' => $menuId, 'reason' => 'published', 'store_ids' => []]],
                $events->dataOf(LiveChanges::EVENT)
            );
        } finally {
            $objects->removeSharedInstance(LiveChanges::class);
            $objects->removeSharedInstance(WriterPurger::class);
            $objects->removeSharedInstance(CachePurger::class);
            ScheduledJobs::restoreClock();
            Menus::deletion()->delete($menuId);
        }
    }

    #[DbIsolation(true)]
    public function testAcknowledgingAPurgeCannotLoseAnIdenticalFailureRecordedDuringDelivery(): void
    {
        $pending = Objects::get(PendingPurgesInterface::class);
        $tags = ['mgm_s_77', 'mgm_st_77', 'mgm_h_1'];
        $pending->record($tags);
        $first = array_search($tags, $pending->pending(), true);
        self::assertIsString($first);

        $pending->record($tags);
        $pending->acknowledge($first);
        $pending->acknowledge($first);

        $remaining = Objects::create(PendingPurgesInterface::class)->pending();
        self::assertArrayNotHasKey($first, $remaining);
        self::assertContains($tags, $remaining);
    }

    private function bar(string $title): TreeInterface
    {
        $item = ['id' => 'i_home', 'k' => 'item', 't' => ['*' => $title], 'link' => ['k' => 'none']];

        return Menus::parser()->parse(json_encode(['v' => 1, 'kids' => [$item]], JSON_THROW_ON_ERROR));
    }
}
