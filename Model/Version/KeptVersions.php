<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Config\VersionKeepingInterface;

/**
 * Removes the replaced regular versions of a menu that go beyond the number of published versions the shop keeps
 * ("Keep Published Versions")
 */
class KeptVersions
{
    /**
     * @param RegularStoreInterface $versions
     * @param ReplacedVersions $replaced
     * @param VersionKeepingInterface $config
     */
    public function __construct(
        private readonly RegularStoreInterface $versions,
        private readonly ReplacedVersions $replaced,
        private readonly VersionKeepingInterface $config
    ) {
    }

    /**
     * Remove a menu's replaced versions beyond the number kept
     *
     * @param int $menuId
     * @param string $instant Now, in UTC
     * @return void
     */
    public function removeBeyondKept(int $menuId, string $instant): void
    {
        $this->versions->deleteByIds($this->replaced->toRemove(
            $this->versions->regularsOf($menuId),
            $instant,
            $this->config->getKeptVersions()
        ));
    }
}
