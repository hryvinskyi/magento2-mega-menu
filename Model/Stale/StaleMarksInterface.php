<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Stale;

/**
 * Why the written menus have to be written again: one mark for each reason, each with a counter
 *
 * Marking is one statement on the connection of the change it is made for, so a mark made inside a transaction that is
 * rolled back goes with it. Every marking raises its reason's counter; a pass reads the marks before it writes and
 * removes afterwards only the marks that still have the counter it read, so a mark made while it writes stays for the
 * next pass. A pass follows a person's change in the admin once the admin has answered, and the every-minute job
 * whatever is marked then.
 */
interface StaleMarksInterface
{
    /**
     * Mark the written menus stale for a reason, raising its counter
     *
     * @param string $reason One of the reasons of `MenuWritingInterface`
     * @return void
     */
    public function mark(string $reason): void;

    /**
     * Get the marks there are now
     *
     * @return array<string,int> Reason → its counter, the reason marked first first
     */
    public function read(): array;

    /**
     * Remove the marks a pass read, each only while it still has the counter that was read
     *
     * @param array<string,int> $read Reason → counter, as `read()` gave them
     * @return void
     */
    public function remove(array $read): void;
}
