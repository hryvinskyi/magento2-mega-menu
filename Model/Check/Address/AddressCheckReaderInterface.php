<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Reads what the nightly check last found for addresses outside the shop
 */
interface AddressCheckReaderInterface
{
    /**
     * Get the last check of each address that was ever checked
     *
     * @param list<string> $urls
     * @return array<string, AddressCheck> By address; an address never checked is left out
     */
    public function checksOf(array $urls): array;
}
