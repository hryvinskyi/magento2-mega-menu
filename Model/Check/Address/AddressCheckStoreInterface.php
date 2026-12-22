<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Keeps what the nightly check found for each address outside the shop: one row per address, its last check
 */
interface AddressCheckStoreInterface extends AddressCheckReaderInterface
{
    /**
     * Keep what an address answered, in place of what it answered before
     *
     * @param string $url
     * @param AddressAnswer $answer
     * @param string $checkedAt UTC, `Y-m-d H:i:s`
     * @return void
     */
    public function record(string $url, AddressAnswer $answer, string $checkedAt): void;

    /**
     * Forget every address but these
     *
     * @param list<string> $urls
     * @return void
     */
    public function keepOnly(array $urls): void;
}
