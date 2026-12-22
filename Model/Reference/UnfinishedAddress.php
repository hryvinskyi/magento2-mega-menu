<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

/**
 * Tells an address nobody has typed to its end: `http://` or `https://` with nothing after it
 *
 * It is what a new link starts from, so a menu holds it until the person types the rest; it leads nowhere until then.
 */
class UnfinishedAddress
{
    private const SCHEME_ALONE = '~^https?://$~iD';

    /**
     * Whether an address is no more than its start
     *
     * @param string $address
     * @return bool
     */
    public function is(string $address): bool
    {
        return preg_match(self::SCHEME_ALONE, $address) === 1;
    }
}
