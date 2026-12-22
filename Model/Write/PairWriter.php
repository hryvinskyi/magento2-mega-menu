<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\MegaMenu\Model\Rule\RuleDates;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveContentInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenHeadsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenStorageInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuBeingWrittenException;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Writes the live menu of one menu for one store view and stores it when it changed
 *
 * It takes the turn of that menu and store view first, and reads everything the written menu is made of inside it —
 * the instant, what is live with the Design it is shown in, and the menu's own row with its name — so that of two
 * writes of one pair the one that read the newer state of the shop is the one stored. A writer whose turn does not
 * come in time stores nothing and says so, rather than storing what it read before; one whose menu was deleted while
 * it waited stores nothing either, and the deletion takes the written menu away.
 *
 * With nothing live the stored written menu is removed. Otherwise the whole menu is built and compared with the head
 * stored. Unchanged output refreshes the source versions, write time and next switch. When output changes,
 * the document, its head, the days its display rules name and the next switch are stored. Nothing is purged here:
 * the caller purges once the tags of every store view it wrote.
 */
class PairWriter
{
    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param ScheduleInterface $schedule
     * @param LiveContentInterface $live
     * @param MenuRepositoryInterface $menus
     * @param MenuBuilder $builder
     * @param WrittenHeadsInterface $heads
     * @param WrittenStorageInterface $store
     * @param PurgedTags $tags
     * @param WrittenMenuCodec $codec
     * @param RuleDates $ruleDates
     * @param PairLockInterface $lock
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly ScheduleInterface $schedule,
        private readonly LiveContentInterface $live,
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuBuilder $builder,
        private readonly WrittenHeadsInterface $heads,
        private readonly WrittenStorageInterface $store,
        private readonly PurgedTags $tags,
        private readonly WrittenMenuCodec $codec,
        private readonly RuleDates $ruleDates,
        private readonly PairLockInterface $lock,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Write a menu for a store view
     *
     * @param int $menuId
     * @param int $storeId
     * @return list<string> The tags to clean; empty when the written menu did not change
     * @throws MenuBeingWrittenException When something else is writing this menu for this store view
     * @throws NoSuchEntityException When the menu no longer exists
     * @throws InvalidExpressionException When a display rule of the live tree is not one about a visit
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function write(int $menuId, int $storeId): array
    {
        return $this->lock->whileWriting($menuId, $storeId, function () use ($menuId, $storeId): array {
            $now = $this->clock->now()->format(self::INSTANT);
            $content = $this->live->contentAt($menuId, $now);
            if ($content === null) {
                return $this->store->delete($menuId, $storeId)
                    ? $this->tags->afterRemoval($menuId, $storeId)
                    : [];
            }
            $before = $this->heads->head($menuId, $storeId);
            $written = $this->builder->build(
                $this->menus->get($menuId),
                $content['tree'],
                $content['design'],
                $storeId
            );
            $nextSwitch = $this->schedule->nextSwitchAfter($menuId, $now);
            $head = $written->getHead();
            $source = [
                'regular' => $content['regularId'],
                'effective' => $content['version']->getId(),
                'revision' => $content['version']->getRevision(),
            ];
            $tags = $this->tags->afterWrite($before, $written);
            if ($tags === []) {
                $this->store->touch($head, $nextSwitch, $now, $source);

                return [];
            }
            $this->store->save(
                $head,
                $this->codec->encode($written),
                $this->ruleDates->of($head),
                $nextSwitch,
                $now,
                $source
            );

            return $tags;
        });
    }
}
