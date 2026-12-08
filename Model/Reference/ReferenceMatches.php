<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;

/**
 * One page of what a search found, immutable
 */
class ReferenceMatches implements ReferenceMatchesInterface
{
    /**
     * @param list<ReferenceMatchInterface> $matches
     * @param bool $more
     */
    public function __construct(private readonly array $matches = [], private readonly bool $more = false)
    {
    }

    /**
     * @inheritDoc
     */
    public function getMatches(): array
    {
        return $this->matches;
    }

    /**
     * @inheritDoc
     */
    public function hasMore(): bool
    {
        return $this->more;
    }
}
