<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

/**
 * The category a search began in
 *
 * A category page stands in one place of the catalogue, a product in as many as the categories it is sorted into.
 * The search belongs to the deepest category all of those places share, and to none when they share none.
 */
class OriginCategory
{
    /**
     * Get the deepest category every place shares
     *
     * @param list<list<int>> $paths One path for each place, from the top category down to its own
     * @return int 0 when there is none
     */
    public function of(array $paths): int
    {
        $shared = $paths[0] ?? [];
        foreach ($paths as $path) {
            $length = 0;
            while (isset($shared[$length], $path[$length]) && $shared[$length] === $path[$length]) {
                $length++;
            }
            $shared = array_slice($shared, 0, $length);
        }

        return $shared === [] ? 0 : $shared[count($shared) - 1];
    }
}
