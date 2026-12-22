<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff;

/**
 * Keeps the moments things of the shop are switched off
 */
interface SwitchedOffRecordInterface
{
    /**
     * Keep the present moment as the one a thing was switched off
     *
     * @param string $kind The code of the kind of reference that links to it
     * @param string $reference The identifier such a reference names it by
     * @param list<int> $storeIds The store views it is switched off in; 0 stands for every one
     * @return void
     */
    public function note(string $kind, string $reference, array $storeIds): void;

    /**
     * Drop the moment of a thing that is on again
     *
     * @param string $kind
     * @param string $reference
     * @param list<int> $storeIds
     * @return void
     */
    public function forget(string $kind, string $reference, array $storeIds): void;
}
