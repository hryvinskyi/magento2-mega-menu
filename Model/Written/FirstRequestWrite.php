<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenu\Model\Write\PairLockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuBeingWrittenException;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Writes the written menu a page asked for and found missing, once however many requests find it missing at once
 *
 * A publish and a placing write every written menu, so a missing one is rare; but when it happens, every request of
 * that moment finds it missing. Each takes the turn of that menu and store view and waits for it no longer than the
 * turn allows. The one that gets it looks for the written menu again before building it: another may have written it
 * while it waited, and then nothing is built. One whose turn does not come answers that there is no head, so its
 * page shows no menu instead of waiting any longer; the write that is going on purges every page of the store view,
 * which clears what such a request let the page cache keep.
 *
 * This runs inside a page request, which must render whatever happens to the menu: a write that fails — a rule that
 * no longer reads, a text that cannot be encoded, the menu deleted meanwhile, a database fault — is logged once and
 * answered as no head, so the page is served without the menu. A turn that did not come is none of those: it is the
 * ordinary way two requests of one moment behave, and nothing is logged for it.
 */
class FirstRequestWrite
{
    private const INSTANT = 'Y-m-d H:i:s';
    private const FAILED = 'A mega menu missing for a store view could not be written for a page.';

    /**
     * @param ScheduleInterface $schedule
     * @param UtcClockInterface $clock
     * @param PairLockInterface $lock
     * @param WrittenHeadsInterface $store
     * @param MenuWritingInterface $writing
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ScheduleInterface $schedule,
        private readonly UtcClockInterface $clock,
        private readonly PairLockInterface $lock,
        private readonly WrittenHeadsInterface $store,
        private readonly MenuWritingInterface $writing,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Write a menu for a store view where it has no written menu, and get its head
     *
     * @param int $menuId
     * @param int $storeId
     * @return WrittenHeadInterface|null Null when nothing of the menu is live, when another request is writing it,
     *         or when the write failed
     */
    public function headOf(int $menuId, int $storeId): ?WrittenHeadInterface
    {
        try {
            return $this->writeOnce($menuId, $storeId);
        } catch (MenuBeingWrittenException) {
            return null;
        } catch (\Throwable $failure) {
            $this->logger->error(self::FAILED, ['menu_id' => $menuId, 'store_id' => $storeId, 'exception' => $failure]);

            return null;
        }
    }

    /**
     * Write the menu in its turn, unless it is not live or another request wrote it while this one waited
     *
     * @param int $menuId
     * @param int $storeId
     * @return WrittenHeadInterface|null
     * @throws MenuBeingWrittenException When the turn did not come in time
     * @throws NoSuchEntityException When the menu disappears while it is written
     * @throws InvalidExpressionException When a display rule of the live tree is not one about a visit
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    private function writeOnce(int $menuId, int $storeId): ?WrittenHeadInterface
    {
        if ($this->schedule->liveAt($menuId, $this->clock->now()->format(self::INSTANT)) === null) {
            return null;
        }

        return $this->lock->whileWriting($menuId, $storeId, function () use ($menuId, $storeId): ?WrittenHeadInterface {
            $head = $this->store->head($menuId, $storeId);
            if ($head !== null) {
                return $head;
            }
            $this->writing->writeFor($menuId, [$storeId], MenuWritingInterface::FIRST_REQUEST);

            return $this->store->head($menuId, $storeId);
        });
    }
}
