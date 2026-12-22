<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;

/**
 * Finds out what an address answers when the server requests it
 */
interface AddressProbeInterface
{
    /**
     * Request an address and tell what came of it
     *
     * @param string $url
     * @return AddressAnswer
     */
    public function probe(string $url): AddressAnswer;
}
