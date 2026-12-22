<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

/**
 * Compare with the last answer, never with an intervening refresh.
 *
 * @phpstan-import-type Answer from ReviewData
 */
class Decision
{
    /**
     * Apply the same decision before allocating a slot and before recording a proposal.
     *
     * @param Answer|null $answer
     * @param string $tree
     * @param bool $ai
     * @param int $value
     * @param int $total
     * @return bool
     */
    public function eligible(?array $answer, string $tree, bool $ai, int $value = 0, int $total = 0): bool
    {
        return $answer === null || $this->returns(
            $ai,
            $answer['tree'],
            $tree,
            $answer['accepted'],
            $answer['value'],
            $answer['total'],
            $value,
            $total
        );
    }

    /**
     * Allow a rejected change back only when the evidence warrants a new answer.
     *
     * @param bool $ai
     * @param string $previousTree
     * @param string $tree
     * @param bool $accepted
     * @param int $previous
     * @param int $previousTotal
     * @param int $value
     * @param int $total
     * @return bool
     */
    public function returns(
        bool $ai,
        string $previousTree,
        string $tree,
        bool $accepted,
        int $previous,
        int $previousTotal,
        int $value,
        int $total
    ): bool {
        if ($accepted) {
            return false;
        }
        return $ai ? $previousTree !== $tree : $this->changed($previous, $previousTotal, $value, $total);
    }

    /**
     * Check for a change of at least one fifth relative to the last answer.
     *
     * @param int $previous
     * @param int $previousTotal
     * @param int $value
     * @param int $total
     * @return bool
     */
    public function changed(int $previous, int $previousTotal, int $value, int $total): bool
    {
        return ($previous !== $value && abs($previous - $value) * 5 >= $previous)
            || ($previousTotal !== $total && abs($previousTotal - $total) * 5 >= $previousTotal);
    }
}
