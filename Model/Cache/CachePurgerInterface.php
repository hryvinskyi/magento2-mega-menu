<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

/**
 * Drops whatever was cached under some of the menus' cache tags: the cached blocks and the cached pages
 */
interface CachePurgerInterface
{
    /**
     * Drop what was cached under these tags; no tag drops nothing
     *
     * @param list<string> $tags
     * @return void
     */
    public function purge(array $tags): void;
}
