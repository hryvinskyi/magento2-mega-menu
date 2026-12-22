<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\ShopProposalInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

/**
 * What a shop's own numbers speak for, with no model involved
 *
 * @phpstan-import-type Evidence from SignalsInterface
 * @phpstan-import-type Pending from Candidates
 */
class Shop
{
    /**
     * @param array<string,ShopProposalInterface> $proposals Asked in their order: of two that offer one category,
     *        the first is heard
     */
    public function __construct(private readonly array $proposals = [])
    {
    }

    /**
     * Ask every kind of change for what it sees in the numbers
     *
     * @param TreeInterface $tree
     * @param Evidence $facts
     * @param callable(string,int,int):bool $eligible Whether a change may be offered, by its identity and the two
     *        numbers it rests on
     * @return list<Pending>
     */
    public function propose(TreeInterface $tree, array $facts, callable $eligible): array
    {
        $rows = [];
        $offered = [];
        foreach ($this->proposals as $proposal) {
            foreach ($proposal->propose($tree, $facts, $eligible) as $row) {
                $category = $row['facts']['numbers']['category'] ?? null;
                if ($category !== null && isset($offered[$category])) {
                    continue;
                }
                if ($category !== null) {
                    $offered[$category] = true;
                }
                $rows[] = $row;
            }
        }

        return $rows;
    }
}
