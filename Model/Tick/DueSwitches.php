<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenu\Model\Written\DueWrittenMenusInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes again the written menus whose next change has come: a campaign's start or end, a regular version taking
 * effect
 *
 * Each menu is written once for its store views that are due; a menu written already in the same pass is passed
 * over, so it is not written and announced twice. A store view whose write fails keeps its next change and is
 * written again by the next pass; the failure is logged and the other menus and store views are still written.
 *
 * @phpstan-import-type DueRow from DueWrittenMenusInterface
 */
class DueSwitches
{
    private const FAILED = 'A mega menu could not be written when its next change came.';

    /**
     * @param MenuWritingInterface $writing
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly MenuWritingInterface $writing,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Write the menus of the rows whose next change has come
     *
     * @param list<DueRow> $rows
     * @param list<int> $passedOver Menus written already in this pass, because a publish of theirs went live
     * @return void
     */
    public function write(array $rows, array $passedOver = []): void
    {
        $byMenu = [];
        foreach ($rows as $row) {
            if ($row['switchDue'] && !in_array($row['menuId'], $passedOver, true)) {
                $byMenu[$row['menuId']][] = $row['storeId'];
            }
        }
        foreach ($byMenu as $menuId => $storeIds) {
            try {
                $this->writing->writeFor(
                    $menuId,
                    $storeIds,
                    MenuWritingInterface::SWITCHED,
                    [],
                    fn (int $storeId, \Throwable $failure) => $this->logger->error(
                        self::FAILED,
                        ['menu_id' => $menuId, 'store_id' => $storeId, 'exception' => $failure]
                    )
                );
            } catch (\Throwable $failure) {
                $this->logger->error(
                    self::FAILED,
                    ['menu_id' => $menuId, 'store_ids' => $storeIds, 'exception' => $failure]
                );
            }
        }
    }
}
