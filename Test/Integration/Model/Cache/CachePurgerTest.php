<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Cache;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Magento\Framework\App\Cache\Type\Block;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A purge removes the cached blocks of the tags it names and tells the page caches to drop their pages
 */
class CachePurgerTest extends TestCase
{
    private const PURGED = 'mega_menu_test_purged_block';
    private const KEPT = 'mega_menu_test_kept_block';

    protected function tearDown(): void
    {
        $cache = Objects::get(CacheInterface::class);
        $cache->remove(self::PURGED);
        $cache->remove(self::KEPT);
    }

    public function testAPurgeRemovesTheCachedBlocksOfItsTagsAndAnnouncesThem(): void
    {
        $cache = Objects::get(CacheInterface::class);
        $cache->save('<nav>menu 77</nav>', self::PURGED, ['mgm_77', Block::CACHE_TAG]);
        $cache->save('<nav>menu 78</nav>', self::KEPT, ['mgm_78', Block::CACHE_TAG]);
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));

        Objects::create(CachePurgerInterface::class, ['eventManager' => $events])->purge(['mgm_77']);

        self::assertFalse($cache->load(self::PURGED));
        self::assertSame('<nav>menu 78</nav>', $cache->load(self::KEPT));
        self::assertSame([['mgm_77']], $events->cleanings());
    }
}
