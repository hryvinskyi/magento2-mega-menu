<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Stale\StaleMarksInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes every menu again once for all the marks found, then removes the marks it read
 *
 * However many changes were marked, one write of every menu follows them all; it is named after the reason marked
 * first. The marks are read before the write and removed with the counters read, so a change marked while the menus
 * are written is followed by the next pass. A menu or a store view that cannot be written is logged and the others
 * are still written; a pass in which a write failed keeps the marks it read, so the next pass writes every menu again.
 *
 * One pass runs at a time, whoever asks for it: a named lock is held from before the marks are read until they are
 * removed, so a pass that waited for another finds only the marks that one did not follow.
 */
class StalePass
{
    private const LOCK = 'hryvinskyi_mega_menu_marks';
    private const FAILED = 'A mega menu could not be written when the written menus were marked stale.';

    /**
     * @param StaleMarksInterface $marks
     * @param MenuWritingInterface $writing
     * @param LockManagerInterface $locks
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly StaleMarksInterface $marks,
        private readonly MenuWritingInterface $writing,
        private readonly LockManagerInterface $locks,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Follow the marks there are, unless another pass runs for longer than this one waits
     *
     * @param int $wait How long a running pass is waited for, in seconds
     * @return void
     */
    public function run(int $wait = 0): void
    {
        if (!$this->locks->lock(self::LOCK, $wait)) {
            return;
        }
        try {
            $this->follow();
        } finally {
            $this->locks->unlock(self::LOCK);
        }
    }

    /**
     * Write every menu for the marks there are, and take the marks away
     *
     * @return void
     */
    private function follow(): void
    {
        $marks = $this->marks->read();
        if ($marks === []) {
            return;
        }
        $failed = false;
        $this->writing->writeEvery(
            (string)array_key_first($marks),
            function (int $menuId, ?int $storeId, \Throwable $failure) use (&$failed): void {
                $failed = true;
                $this->logger->error(
                    self::FAILED,
                    $storeId === null
                        ? ['menu_id' => $menuId, 'exception' => $failure]
                        : ['menu_id' => $menuId, 'store_id' => $storeId, 'exception' => $failure]
                );
            }
        );
        if (!$failed) {
            $this->marks->remove($marks);
        }
    }
}
