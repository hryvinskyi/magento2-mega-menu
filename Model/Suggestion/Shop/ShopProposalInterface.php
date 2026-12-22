<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * One kind of change a shop's own numbers can speak for
 *
 * @phpstan-import-type Evidence from SignalsInterface
 * @phpstan-import-type Pending from Candidates
 */
interface ShopProposalInterface
{
    /**
     * Look for changes of this kind
     *
     * @param TreeInterface $tree The draft the changes are for
     * @param Evidence $facts
     * @param callable(string,int,int):bool $eligible Whether a change may be offered, by its identity and the two
     *        numbers it rests on: one that was answered stays away until they move
     * @return list<Pending> The strongest first
     */
    public function propose(TreeInterface $tree, array $facts, callable $eligible): array;
}
