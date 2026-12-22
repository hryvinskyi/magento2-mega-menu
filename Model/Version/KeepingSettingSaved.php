<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Stale\Settings\SettingsSavedInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\VersionKeepingInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;

/**
 * Removes what every menu holds beyond the number of versions to keep, once that number was saved
 *
 * Publishing trims the menu that is published; a lowered number has to hold for the menus nobody publishes too. Each
 * menu is trimmed with its row locked, as a publish trims it.
 */
class KeepingSettingSaved implements SettingsSavedInterface
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param TransactionInterface $transaction
     * @param MenuLockInterface $menuLocks
     * @param KeptVersions $kept
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly TransactionInterface $transaction,
        private readonly MenuLockInterface $menuLocks,
        private readonly KeptVersions $kept,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function saved(?int $websiteId, ?int $storeId, ?array $changedPaths): void
    {
        if ($changedPaths !== null
            && !in_array(VersionKeepingInterface::XML_PATH_KEEP_VERSIONS, $changedPaths, true)
        ) {
            return;
        }
        foreach ($this->menus->getList() as $menu) {
            $this->transaction->run(function () use ($menu): void {
                if ($this->menuLocks->lock($menu->getId())) {
                    $this->kept->removeBeyondKept(
                        $menu->getId(),
                        $this->clock->now()->format(Instant::FORMAT)
                    );
                }
            });
        }
    }
}
