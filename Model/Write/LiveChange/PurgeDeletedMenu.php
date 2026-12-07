<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\LiveChange;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Write\PurgedTags;

/**
 * Purges whatever printed a menu that was deleted
 *
 * Its written menus went with it. The pages whose header showed it were purged when the deletion was announced; a
 * page or a block that printed it where it was placed by hand carries the menu's own tags, which are cleaned here.
 */
class PurgeDeletedMenu implements LiveChangeReactionInterface
{
    /**
     * @param PurgedTags $tags
     * @param CachePurgerInterface $purger
     */
    public function __construct(
        private readonly PurgedTags $tags,
        private readonly CachePurgerInterface $purger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function react(int $menuId, string $reason, array $storeIds): void
    {
        $this->purger->purge($this->tags->afterRemoval($menuId));
    }
}
