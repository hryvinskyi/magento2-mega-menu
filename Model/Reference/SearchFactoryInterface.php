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
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceQueryInterface;

/**
 * Creates what the search over the kinds of reference asks and answers with; each method creates one object from
 * its arguments and computes nothing
 *
 * What a single kind creates is published instead (Api\Reference\ReferenceMatchFactoryInterface), because a kind
 * another module brings creates matches of its own; asking a kind and paging what they answered is this module's.
 */
interface SearchFactoryInterface
{
    /**
     * What one kind is asked to look for
     *
     * @param string $words
     * @param int $storeId
     * @param int $limit
     * @return ReferenceQueryInterface
     */
    public function query(string $words, int $storeId, int $limit): ReferenceQueryInterface;

    /**
     * One page of what the kinds found
     *
     * @param list<ReferenceMatchInterface> $matches
     * @param bool $more Whether a page follows this one
     * @return ReferenceMatchesInterface
     */
    public function matches(array $matches, bool $more): ReferenceMatchesInterface;
}
