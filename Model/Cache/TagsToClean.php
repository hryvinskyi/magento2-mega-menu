<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

use Magento\Framework\DataObject\IdentityInterface;

/**
 * The cache tags one purge names, announced to the page caches as the identity of what changed
 *
 * A new instance names no tag; the tags arrive through withTags(), which answers a copy.
 */
class TagsToClean implements IdentityInterface
{
    /**
     * @var list<string>
     */
    private array $tags = [];

    /**
     * A copy naming these tags
     *
     * @param list<string> $tags
     * @return self
     */
    public function withTags(array $tags): self
    {
        $copy = clone $this;
        $copy->tags = $tags;

        return $copy;
    }

    /**
     * Get the tags to clean
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return $this->tags;
    }
}
