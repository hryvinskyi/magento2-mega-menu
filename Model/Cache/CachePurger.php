<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\ManagerInterface;

/**
 * Drops what was cached under some tags, in both places it can be
 *
 * The application cache is cleaned by tag, which drops the cached blocks. The page caches are told through the
 * platform's `clean_cache_by_tags` event, whose listeners drop the cached pages of the built-in page cache and send
 * a caching proxy its purge; they drop pages only, never a cached block, so both halves are needed. No tag cleans
 * nothing: the application cache cleaned with no tag would drop everything it holds.
 */
class CachePurger implements CachePurgerInterface
{
    private const EVENT = 'clean_cache_by_tags';

    /**
     * @param CacheInterface $cache
     * @param ManagerInterface $eventManager
     * @param TagsToCleanFactory $tagsToClean
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly ManagerInterface $eventManager,
        private readonly TagsToCleanFactory $tagsToClean
    ) {
    }

    /**
     * @inheritDoc
     */
    public function purge(array $tags): void
    {
        $tags = array_values(array_unique($tags));
        if ($tags === []) {
            return;
        }
        $this->cache->clean($tags);
        $this->eventManager->dispatch(self::EVENT, ['object' => $this->tagsToClean->create()->withTags($tags)]);
    }
}
