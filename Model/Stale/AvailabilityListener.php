<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Stale;

use Hryvinskyi\CategoryAvailability\Api\AvailabilityChangeListenerInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;

/**
 * Marks the written menus stale when a category became empty or stopped being empty
 *
 * Only such a change can add or remove a category from a menu; a change of a category's figures alone waits for the
 * nightly refresh, so a stock change that leaves every category as it was rewrites no menu and purges no page.
 */
class AvailabilityListener implements AvailabilityChangeListenerInterface
{
    private const FLIPS = [ChangeKind::BecameEmpty, ChangeKind::BecameAvailable];

    /**
     * @param StaleMarksInterface $marks
     */
    public function __construct(private readonly StaleMarksInterface $marks)
    {
    }

    /**
     * @inheritDoc
     */
    public function onAvailabilityChanged(array $changes): void
    {
        foreach ($changes as $change) {
            if (in_array($change->getKind(), self::FLIPS, true)) {
                $this->marks->mark(MenuWritingInterface::AVAILABILITY);

                return;
            }
        }
    }
}
