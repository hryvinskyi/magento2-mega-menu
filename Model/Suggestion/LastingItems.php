<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;

/**
 * The parts of a menu's bar that visitors could already use at a moment in the past
 *
 * Few clicks speak against an item only when it stood in the bar the whole time they were counted: one added since
 * had fewer days to be clicked. They are read from the regular version in effect at that moment; when no version of
 * the menu was in effect, or the shop no longer keeps it, nothing is known of any part.
 */
class LastingItems
{
    /**
     * @param RegularStoreInterface $versions
     * @param LiveVersionRule $rule
     */
    public function __construct(
        private readonly RegularStoreInterface $versions,
        private readonly LiveVersionRule $rule
    ) {
    }

    /**
     * Get the parts that stood in a menu's bar at a moment
     *
     * @param int $menuId
     * @param \DateTimeImmutable $moment
     * @return array<string,true> By the part's identifier
     */
    public function since(int $menuId, \DateTimeImmutable $moment): array
    {
        $version = $this->rule->regularInEffect(
            $this->versions->regularsOf($menuId),
            gmdate(Instant::FORMAT, $moment->getTimestamp())
        );
        $lasting = [];
        foreach ($version?->getTree()?->getParts() ?? [] as $part) {
            $lasting[$part->getId()] = true;
        }

        return $lasting;
    }
}
