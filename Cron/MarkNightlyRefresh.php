<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Cron;

use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;

/**
 * Once a night, marks every written menu stale, so the next every-minute pass works out their figures again: product
 * counts, the products of products blocks, the values of filter links
 */
class MarkNightlyRefresh
{
    /**
     * @param StaleMarksInterface $marks
     */
    public function __construct(private readonly StaleMarksInterface $marks)
    {
    }

    /**
     * Mark the written menus stale for the night
     *
     * @return void
     */
    public function execute(): void
    {
        $this->marks->mark(MenuWritingInterface::NIGHTLY);
    }
}
