<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

/**
 * What visitors searched for, by store view and local day: the term, the category the search began in, how often
 *
 * Never who searched, and no time of day.
 *
 * @phpstan-type Searched array{term:string,searches:int,origins:array<int,int>}
 */
interface SearchTermsInterface
{
    /**
     * Count one more search in a row that is there
     *
     * @param int $storeId
     * @param string $day
     * @param string $term
     * @param int $categoryId 0 for a search that began in no category
     * @return bool False when the day has no such row yet
     */
    public function add(int $storeId, string $day, string $term, int $categoryId): bool;

    /**
     * Begin a row with its first search
     *
     * @param int $storeId
     * @param string $day
     * @param string $term
     * @param int $categoryId 0 for a search that began in no category
     * @return void
     */
    public function start(int $storeId, string $day, string $term, int $categoryId): void;

    /**
     * Count the rows a store view has on a day
     *
     * @param int $storeId
     * @param string $day
     * @return int
     */
    public function rowsOn(int $storeId, string $day): int;

    /**
     * Add up a window, both days included
     *
     * @param int $storeId
     * @param string $from
     * @param string $to
     * @return array{terms:int,searches:int} Different terms, and the searches for them
     */
    public function totals(int $storeId, string $from, string $to): array;

    /**
     * Get the terms searched for at least so often in a window, both days included
     *
     * @param int $storeId
     * @param string $from
     * @param string $to
     * @param int $least
     * @return list<Searched> The most searched first; origins are category IDs → searches, 0 for no category
     */
    public function frequent(int $storeId, string $from, string $to, int $least): array;

    /**
     * Remove the days before one
     *
     * @param int $storeId
     * @param string $day
     * @return void
     */
    public function removeBefore(int $storeId, string $day): void;
}
