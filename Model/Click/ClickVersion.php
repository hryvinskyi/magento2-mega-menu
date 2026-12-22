<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Click;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenStorageInterface;

/**
 * A content revision can span several versions, even when a campaign replaces the regular menu.
 *
 * @phpstan-import-type Source from WrittenStorageInterface
 */
class ClickVersion
{
    /**
     * @param VersionLookupInterface $versions
     * @param LiveVersionRule $rule
     */
    public function __construct(
        private readonly VersionLookupInterface $versions,
        private readonly LiveVersionRule $rule
    ) {
    }

    /**
     * Compare both layers at the write and the navigation using one schedule.
     *
     * @param int $menuId
     * @param string $writtenAt
     * @param string $instant
     * @param Source $source
     * @return int|null
     */
    public function at(int $menuId, string $writtenAt, string $instant, array $source): ?int
    {
        if ($writtenAt > $instant) {
            return null;
        }
        $versions = $this->versions->listOf($menuId);
        $regular = $this->rule->regularInEffect($versions, $instant);
        if ($regular === null || $regular->getId() !== $source['regular'] || $regular->getSavedAt() > $writtenAt
            || $regular->getId() !== $this->rule->regularInEffect($versions, $writtenAt)?->getId()
        ) {
            return null;
        }
        $campaign = $this->rule->campaignLive($versions, $instant);
        if ($campaign?->getId() !== $this->rule->campaignLive($versions, $writtenAt)?->getId()
            || ($campaign !== null && $campaign->getSavedAt() > $writtenAt)
        ) {
            return null;
        }

        $winner = $campaign ?? $regular;

        return $winner->getId() === $source['effective'] && $winner->getRevision() === $source['revision']
            ? $winner->getId()
            : null;
    }
}
