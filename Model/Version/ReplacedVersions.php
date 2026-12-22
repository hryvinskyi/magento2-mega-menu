<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Which replaced regular versions of a menu go when the shop keeps only some ("Keep Published Versions")
 *
 * A replaced version is a regular version that went live before the one in effect took over. The number the shop
 * keeps counts the published versions a menu has, the one in effect among them, so the newest replaced ones, by
 * number, are kept up to one fewer; 0 keeps all. The version in effect and a version still going
 * live later are never replaced. A placement still waiting for the minute job keeps its version until applied.
 */
class ReplacedVersions
{
    /**
     * @param LiveVersionRule $rule
     */
    public function __construct(private readonly LiveVersionRule $rule)
    {
    }

    /**
     * Get the replaced versions beyond the number kept
     *
     * @param list<VersionInterface> $regulars The regular versions of one menu
     * @param string $instant Now, in UTC
     * @param int $keep How many published versions are kept, the one in effect counted; 0 keeps all
     * @return list<int> The ids of the versions to remove, the oldest first
     */
    public function toRemove(array $regulars, string $instant, int $keep): array
    {
        if ($keep <= 0) {
            return [];
        }
        $inEffect = $this->rule->regularInEffect($regulars, $instant);
        if ($inEffect === null) {
            return [];
        }
        $replaced = array_values(array_filter(
            $regulars,
            static fn (VersionInterface $version): bool => $version->getKind() === VersionInterface::KIND_REGULAR
                && $version->getId() !== $inEffect->getId()
                && $version->getLiveFrom() !== null
                && $version->getLiveFrom() <= $instant
                && $version->getUnappliedPlacement() === null
        ));
        usort(
            $replaced,
            static fn (VersionInterface $a, VersionInterface $b): int => $a->getNumber() <=> $b->getNumber()
        );

        return array_map(
            static fn (VersionInterface $version): int => $version->getId(),
            array_slice($replaced, 0, max(0, count($replaced) - ($keep - 1)))
        );
    }
}
