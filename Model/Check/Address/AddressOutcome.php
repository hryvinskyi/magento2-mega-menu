<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * What came of requesting an address outside the shop
 *
 * The values are stored and never change.
 */
enum AddressOutcome: string
{
    /**
     * The address answered with a page
     */
    case Ok = 'ok';

    /**
     * The address answered, with an error or a redirect that leads nowhere
     */
    case Dead = 'dead';

    /**
     * No answer came in time, or the redirects did not end
     */
    case Unreachable = 'unreachable';

    /**
     * The address was not requested: it is not a public http or https address
     */
    case Refused = 'refused';
}
