<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenuApi\Api\Data\SwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * The instants after a given one at which what is live of a menu changes
 *
 * What is live is the regular version in effect and the campaign laid over it. It can change only where a campaign
 * starts or ends or a regular version goes live; such an instant is a switch only when the live pair differs from
 * the one before it, so a campaign ending under one that started later, or campaigns of a menu with no regular
 * version, are no switch. At a switch, a campaign that starts then takes over; otherwise a campaign that stops
 * being live hands back; otherwise the regular version that went live takes over.
 */
class Switches
{
    /**
     * @param LiveVersionRule $rule
     * @param SwitchFactoryInterface $factory
     */
    public function __construct(
        private readonly LiveVersionRule $rule,
        private readonly SwitchFactoryInterface $factory
    ) {
    }

    /**
     * Get the switches of a menu after an instant
     *
     * @param list<VersionInterface> $versions The versions of one menu, of any kind
     * @param string $instant
     * @return list<SwitchInterface> Soonest first
     */
    public function after(array $versions, string $instant): array
    {
        $switches = [];
        $before = $instant;
        foreach ($this->candidates($versions, $instant) as $at) {
            $switch = $this->switchAt($versions, $before, $at);
            if ($switch !== null) {
                $switches[] = $switch;
            }
            $before = $at;
        }

        return $switches;
    }

    /**
     * The switch at an instant, if what is live there differs from what was live at the instant before
     *
     * @param list<VersionInterface> $versions
     * @param string $before An instant at which what is live is the same up to the one asked about
     * @param string $at
     * @return SwitchInterface|null
     */
    private function switchAt(array $versions, string $before, string $at): ?SwitchInterface
    {
        $regular = $this->rule->regularInEffect($versions, $at);
        $campaign = $this->rule->campaignLive($versions, $at);
        $campaignBefore = $this->rule->campaignLive($versions, $before);
        $sameRegular = $regular?->getId() === $this->rule->regularInEffect($versions, $before)?->getId();
        $sameCampaign = $campaign?->getId() === $campaignBefore?->getId();
        if ($regular === null || ($sameRegular && $sameCampaign)) {
            return null;
        }
        if ($sameCampaign) {
            return $this->factory->create($regular->getMenuId(), $at, $regular, true);
        }
        if ($campaign !== null && ($campaign->getStartsAt() === $at || $campaignBefore === null)) {
            return $this->factory->create($campaign->getMenuId(), $at, $campaign, true);
        }

        return $campaignBefore === null
            ? null
            : $this->factory->create($campaignBefore->getMenuId(), $at, $campaignBefore, false);
    }

    /**
     * The instants after the given one at which a campaign starts or ends or a regular version goes live
     *
     * @param list<VersionInterface> $versions
     * @param string $instant
     * @return list<string> In time order, each once
     */
    private function candidates(array $versions, string $instant): array
    {
        $instants = [];
        foreach ($versions as $version) {
            foreach ([$version->getLiveFrom(), $version->getStartsAt(), $version->getEndsAt()] as $candidate) {
                if ($candidate !== null && $candidate > $instant) {
                    $instants[$candidate] = $candidate;
                }
            }
        }
        sort($instants);

        return $instants;
    }
}
