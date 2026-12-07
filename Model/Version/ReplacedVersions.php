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
 * A replaced version is a regular version that went live before the one in effect took over. The newest of them, by
 * number, are kept up to the number the shop keeps; 0 keeps all. The version in effect and a version still going
 * live later are never replaced, so never removed; campaigns are not regular versions and are never counted.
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
     * @param int $keep How many replaced versions are kept; 0 keeps all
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
        ));
        usort(
            $replaced,
            static fn (VersionInterface $a, VersionInterface $b): int => $a->getNumber() <=> $b->getNumber()
        );

        return array_map(
            static fn (VersionInterface $version): int => $version->getId(),
            array_slice($replaced, 0, max(0, count($replaced) - $keep))
        );
    }
}
