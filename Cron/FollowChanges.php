<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Cron;

use Hryvinskyi\MegaMenu\Model\Tick\Tick;

/**
 * The scheduled run, every minute: the written menus follow what was marked, the schedule and the days display
 * rules name
 */
class FollowChanges
{
    /**
     * @param Tick $tick
     */
    public function __construct(private readonly Tick $tick)
    {
    }

    /**
     * Run one pass; ends at once while another one runs
     *
     * @return void
     */
    public function execute(): void
    {
        $this->tick->run();
    }
}
