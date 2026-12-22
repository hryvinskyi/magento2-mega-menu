<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\SwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;

/**
 * Answers which version of a stored menu is live at an instant, its tree and Design, and when that changes
 */
class Schedule implements ScheduleInterface, LiveContentInterface
{
    /**
     * @param VersionLookupInterface $versions
     * @param MenuRepositoryInterface $menus
     * @param LiveVersionRule $rule
     * @param Switches $switches
     * @param TreeChangesInterface $changes
     */
    public function __construct(
        private readonly VersionLookupInterface $versions,
        private readonly MenuRepositoryInterface $menus,
        private readonly LiveVersionRule $rule,
        private readonly Switches $switches,
        private readonly TreeChangesInterface $changes
    ) {
    }

    /**
     * @inheritDoc
     */
    public function liveAt(int $menuId, string $instant): ?VersionInterface
    {
        return $this->rule->liveAt($this->versions->listOf($menuId), $instant);
    }

    /**
     * @inheritDoc
     */
    public function liveTreeAt(int $menuId, string $instant): ?TreeInterface
    {
        return $this->contentAt($menuId, $instant)['tree'] ?? null;
    }

    /**
     * @inheritDoc
     */
    public function contentAt(int $menuId, string $instant): ?array
    {
        $versions = $this->versions->listOf($menuId);
        $regular = $this->rule->regularInEffect($versions, $instant);
        $tree = $regular?->getTree();
        if ($regular === null || $tree === null) {
            return null;
        }
        $campaign = $this->rule->campaignLive($versions, $instant);

        return [
            'regularId' => $regular->getId(),
            'version' => $campaign ?? $regular,
            'tree' => $campaign === null ? $tree : $this->changes->apply($tree, $campaign->getChanges()),
            'design' => $this->designOf($regular),
        ];
    }

    /**
     * @inheritDoc
     */
    public function nextSwitchAfter(int $menuId, string $instant): ?string
    {
        $switches = $this->switches->after($this->versions->listOf($menuId), $instant);

        return isset($switches[0]) ? $switches[0]->getAt() : null;
    }

    /**
     * @inheritDoc
     */
    public function upcoming(string $instant, int $limit = 10): array
    {
        $switches = [];
        foreach ($this->menus->getList() as $menu) {
            array_push($switches, ...$this->switches->after($this->versions->listOf($menu->getId()), $instant));
        }
        usort(
            $switches,
            static fn (SwitchInterface $a, SwitchInterface $b): int => [$a->getAt(), $a->getMenuId()]
                <=> [$b->getAt(), $b->getMenuId()]
        );

        return array_slice($switches, 0, max(0, $limit));
    }

    /**
     * The Design a regular version is shown in
     *
     * @param VersionInterface $regular
     * @return MenuDesignInterface
     * @throws \LogicException When it holds none, which only a campaign does
     */
    private function designOf(VersionInterface $regular): MenuDesignInterface
    {
        return $regular->getDesign()
            ?? throw new \LogicException(sprintf('The regular version %d holds no Design.', $regular->getId()));
    }
}
