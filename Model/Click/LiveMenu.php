<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The menu a page was served with, as long as it is still the written one, and the version and day it counts for.
 *
 * @phpstan-import-type Snapshot from WrittenSnapshotsInterface
 * @phpstan-type Moment array{version:int,written:Snapshot,day:string}
 */
class LiveMenu implements ClickVersionInterface
{
    /**
     * @param MenuSwitchInterface $menuSwitch
     * @param ClickSettingsInterface $settings
     * @param WrittenMenuLookupInterface $menus
     * @param ClickVersion $versions
     * @param WrittenSnapshotsInterface $snapshots
     * @param StoreClocksInterface $clocks
     */
    public function __construct(
        private readonly MenuSwitchInterface $menuSwitch,
        private readonly ClickSettingsInterface $settings,
        private readonly WrittenMenuLookupInterface $menus,
        private readonly ClickVersion $versions,
        private readonly WrittenSnapshotsInterface $snapshots,
        private readonly StoreClocksInterface $clocks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function current(int $menuId, int $storeId, string $revision): ?int
    {
        return $this->written($menuId, $storeId, $revision, false) === null
            ? null
            : $this->moment($menuId, $storeId, $revision)['version'] ?? null;
    }

    /**
     * Get the menu a store view shows and counts.
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @return WrittenMenuInterface|null
     */
    public function counted(int $menuId, int $storeId, string $revision): ?WrittenMenuInterface
    {
        return $this->written($menuId, $storeId, $revision, true);
    }

    /**
     * Confirm the written winner at the same instant that determines the store day.
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @return Moment|null
     */
    public function moment(int $menuId, int $storeId, string $revision): ?array
    {
        $local = $this->clocks->forStore($storeId)->now();
        $instant = gmdate('Y-m-d H:i:s', $local->getTimestamp());
        $written = $this->snapshots->snapshot($menuId, $storeId, $revision, $instant);
        if ($written === null) {
            return null;
        }
        $version = $this->versions->at($menuId, $written['writtenAt'], $instant, $written['source']);

        return $version === null ? null : [
            'version' => $version,
            'written' => $written,
            'day' => $local->format('Y-m-d'),
        ];
    }

    /**
     * Read the menu a store view shows when it is still the one the page names.
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $revision
     * @param bool $counting Whether the store view must keep local counts
     * @return WrittenMenuInterface|null
     */
    private function written(int $menuId, int $storeId, string $revision, bool $counting): ?WrittenMenuInterface
    {
        if ($menuId <= 0 || $storeId <= 0 || $revision === '') {
            return null;
        }
        try {
            if (!$this->menuSwitch->isEnabled($storeId) || ($counting && !$this->settings->enabled($storeId))) {
                return null;
            }
            $menu = $this->menus->writtenMenuOf($menuId, $storeId);
        } catch (NoSuchEntityException) {
            return null;
        }
        $head = $menu?->getHead();

        return $head?->getMenuId() === $menuId && $head->getStoreId() === $storeId
            && $head->getRevision() === $revision ? $menu : null;
    }
}
