<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchTermsInterface;

/**
 * Search totals held in memory, beside a number of rows other visitors have filled the day with
 *
 * @phpstan-import-type Searched from SearchTermsInterface
 */
class SearchTermsFake implements SearchTermsInterface
{
    /**
     * Searches by `<store view>/<day>/<term>/<category>`
     *
     * @var array<string,int>
     */
    public array $rows = [];

    /**
     * The rows of the day that are not held here
     *
     * @var int
     */
    public int $others = 0;

    public function add(int $storeId, string $day, string $term, int $categoryId): bool
    {
        $key = "$storeId/$day/$term/$categoryId";
        if (!isset($this->rows[$key])) {
            return false;
        }
        $this->rows[$key]++;

        return true;
    }

    public function start(int $storeId, string $day, string $term, int $categoryId): void
    {
        $this->rows["$storeId/$day/$term/$categoryId"] = 1;
    }

    public function rowsOn(int $storeId, string $day): int
    {
        return $this->others + count($this->rows);
    }

    public function totals(int $storeId, string $from, string $to): array
    {
        $found = $this->frequent($storeId, $from, $to, 1);

        return ['terms' => count($found), 'searches' => array_sum(array_column($found, 'searches'))];
    }

    public function frequent(int $storeId, string $from, string $to, int $least): array
    {
        $found = [];
        foreach ($this->rows as $key => $searches) {
            [$store, $day, $term, $origin] = explode('/', $key);
            if ((int)$store !== $storeId || $day < $from || $day > $to) {
                continue;
            }
            $found[$term]['term'] = $term;
            $found[$term]['searches'] = ($found[$term]['searches'] ?? 0) + $searches;
            $found[$term]['origins'][(int)$origin] = ($found[$term]['origins'][(int)$origin] ?? 0) + $searches;
        }
        foreach (array_keys($found) as $term) {
            ksort($found[$term]['origins']);
        }
        usort($found, static fn (array $a, array $b): int => $b['searches'] <=> $a['searches']);

        return array_values(array_filter(
            $found,
            static fn (array $term): bool => $term['searches'] >= $least
        ));
    }

    public function removeBefore(int $storeId, string $day): void
    {
        $this->rows = array_filter(
            $this->rows,
            static fn (string $key): bool => explode('/', $key)[1] >= $day,
            ARRAY_FILTER_USE_KEY
        );
    }
}
