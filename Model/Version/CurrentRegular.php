<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * The regular version of a menu in effect now; a menu that has one is live
 *
 * Campaigns are laid over the regular version in effect, so a menu without one has nothing live whatever campaigns
 * it holds.
 */
class CurrentRegular
{
    private const INSTANT = 'Y-m-d H:i:s';

    /**
     * @param RegularStoreInterface $versions
     * @param LiveVersionRule $rule Which regular version is in effect at an instant
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly RegularStoreInterface $versions,
        private readonly LiveVersionRule $rule,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * Get the regular version of a menu in effect now
     *
     * @param int $menuId
     * @return VersionInterface|null Null when the menu was never published, or does not exist
     */
    public function of(int $menuId): ?VersionInterface
    {
        return $this->rule->regularInEffect(
            $this->versions->regularsOf($menuId),
            $this->clock->now()->format(self::INSTANT)
        );
    }

    /**
     * Whether a menu is live now
     *
     * @param int $menuId
     * @return bool
     */
    public function isLive(int $menuId): bool
    {
        return $this->of($menuId) !== null;
    }
}
