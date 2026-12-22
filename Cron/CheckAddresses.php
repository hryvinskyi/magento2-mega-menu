<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Cron;

use Hryvinskyi\MegaMenu\Model\Check\Address\NightlyAddressCheck;

/**
 * The scheduled run, in a cron group of its own, so the other jobs of the menus never wait behind it: once a night,
 * in as many runs as it takes, it checks the addresses outside the shop that the menus link to
 */
class CheckAddresses
{
    /**
     * @param NightlyAddressCheck $check
     */
    public function __construct(private readonly NightlyAddressCheck $check)
    {
    }

    /**
     * Run the check once; ends at once while another run holds it, while nothing is due, or while it is switched off
     *
     * @return void
     */
    public function execute(): void
    {
        $this->check->run();
    }
}
