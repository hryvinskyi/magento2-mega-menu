<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Which version of a menu is live at an instant
 *
 * The regular version in effect is the regular version with the latest start that is not after the instant; of two
 * that start together, the higher number. A campaign runs from its start up to, not including, its end. The live
 * version is the running campaign that started latest (the later id when two start together), otherwise the regular
 * version in effect. A campaign is laid over the regular version in effect, so before the first regular version
 * nothing is live, whatever campaigns exist. A draft is never live.
 *
 * Instants are UTC texts `Y-m-d H:i:s`, which compare as texts in time order.
 */
class LiveVersionRule
{
    /**
     * Get the version live at an instant
     *
     * @param list<VersionInterface> $versions The versions of one menu, of any kind
     * @param string $instant
     * @return VersionInterface|null Null when nothing is live
     */
    public function liveAt(array $versions, string $instant): ?VersionInterface
    {
        return $this->campaignLive($versions, $instant) ?? $this->regularInEffect($versions, $instant);
    }

    /**
     * Get the regular version in effect at an instant
     *
     * @param list<VersionInterface> $versions The versions of one menu, of any kind
     * @param string $instant
     * @return VersionInterface|null Null when no regular version has started yet
     */
    public function regularInEffect(array $versions, string $instant): ?VersionInterface
    {
        $inEffect = null;
        foreach ($versions as $version) {
            $liveFrom = $version->getLiveFrom();
            if ($version->getKind() !== VersionInterface::KIND_REGULAR || $liveFrom === null || $liveFrom > $instant) {
                continue;
            }
            if ($inEffect === null
                || [$liveFrom, $version->getNumber()] > [$inEffect->getLiveFrom(), $inEffect->getNumber()]
            ) {
                $inEffect = $version;
            }
        }

        return $inEffect;
    }

    /**
     * Get the campaign live at an instant: the running one that started latest
     *
     * @param list<VersionInterface> $versions The versions of one menu, of any kind
     * @param string $instant
     * @return VersionInterface|null Null when no campaign runs, or no regular version is in effect to lay it over
     */
    public function campaignLive(array $versions, string $instant): ?VersionInterface
    {
        if ($this->regularInEffect($versions, $instant) === null) {
            return null;
        }
        $live = null;
        foreach ($versions as $version) {
            if (!$this->runs($version, $instant)) {
                continue;
            }
            if ($live === null
                || [$version->getStartsAt(), $version->getId()] > [$live->getStartsAt(), $live->getId()]
            ) {
                $live = $version;
            }
        }

        return $live;
    }

    /**
     * Whether a version is a campaign that runs at an instant: from its start up to, not including, its end
     *
     * A campaign without dates runs at no instant.
     *
     * @param VersionInterface $version
     * @param string $instant
     * @return bool
     */
    public function runs(VersionInterface $version, string $instant): bool
    {
        $startsAt = $version->getStartsAt();
        $endsAt = $version->getEndsAt();

        return $version->getKind() === VersionInterface::KIND_CAMPAIGN
            && $startsAt !== null
            && $endsAt !== null
            && $startsAt <= $instant
            && $instant < $endsAt;
    }
}
