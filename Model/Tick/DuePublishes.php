<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Version\PublicationOutboxInterface;
use Hryvinskyi\MegaMenu\Model\Version\Publishing;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledGoingLive;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Psr\Log\LoggerInterface;

/**
 * Applies the publishes set for a time whose time has come
 *
 * It looks at the versions, not at the written menus: a menu never published, and a store view a publish adds, have
 * no written menu yet. The minute job holds its lock through delivery. A failed announcement stays in the outbox
 * for the next pass, even if a newer publication has already replaced the version.
 */
class DuePublishes
{
    private const FAILED = 'A mega menu publish set for a time could not go live.';

    /**
     * @param ScheduledStoreInterface $store
     * @param ScheduledGoingLive $goingLive
     * @param LoggerInterface $logger
     * @param PublicationOutboxInterface $outbox
     * @param LiveChanges $changes
     */
    public function __construct(
        private readonly ScheduledStoreInterface $store,
        private readonly ScheduledGoingLive $goingLive,
        private readonly LoggerInterface $logger,
        private readonly PublicationOutboxInterface $outbox,
        private readonly LiveChanges $changes
    ) {
    }

    /**
     * Apply the publishes whose time has come
     *
     * @param string $now UTC `Y-m-d H:i:s`
     * @return list<int> Menus whose publication handles the write, including retries
     */
    public function apply(string $now): array
    {
        $applied = $this->applyPlacements($now);
        foreach ($this->outbox->pending() as $versionId => $message) {
            $menuId = $message['menuId'];
            $applied[$menuId] = $menuId;
            try {
                $this->changes->announce($menuId, Publishing::PUBLISHED, $message['storeIds']);
                $this->outbox->acknowledge($versionId);
            } catch (\Throwable $failure) {
                $this->logger->error(
                    'A scheduled mega menu publication could not be announced.',
                    ['menu_id' => $menuId, 'version_id' => $versionId, 'exception' => $failure]
                );
            }
        }

        return array_values($applied);
    }

    /**
     * Apply placements in order while letting independent menus proceed after a failure.
     *
     * Each failed or deferred publication holds its menu and all its requested headers for this pass.
     * A later publication that needs any of them can introduce more headers that must also wait.
     *
     * @param string $now Current time in UTC
     * @return array<int, int> Applied menu ids keyed by menu id
     */
    private function applyPlacements(string $now): array
    {
        $applied = [];
        $waitingMenus = [];
        $waitingHeaders = [];
        foreach ($this->store->dueBy($now) as $due) {
            $menuId = $due->getMenuId();
            $headers = [];
            try {
                $placement = $due->getPlacement();
                if ($placement?->getPlace() === MenuInterface::PLACE_HEADER) {
                    $headers = array_fill_keys($placement->getStoreIds(), true);
                }
                if (!isset($waitingMenus[$menuId]) && array_intersect_key($headers, $waitingHeaders) === []) {
                    if ($this->goingLive->apply($due, $now)) {
                        $applied[$menuId] = $menuId;
                    }
                    continue;
                }
            } catch (\Throwable $failure) {
                $this->logger->error(
                    self::FAILED,
                    ['menu_id' => $menuId, 'version_id' => $due->getId(), 'exception' => $failure]
                );
            }
            $waitingMenus[$menuId] = true;
            $waitingHeaders += $headers;
        }

        return $applied;
    }
}
