<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingOutlookInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeDiffInterface;

/**
 * How many changes publishing a menu's draft would make: each change of its tree, one for its Design when it
 * differs from the live version's, and one when publishing moves the menu
 *
 * A Design is the same whatever order its breakpoint sets are named in.
 */
class DraftDifference
{
    /**
     * @param TreeDiffInterface $diff
     * @param PublishingOutlookInterface $outlook
     */
    public function __construct(
        private readonly TreeDiffInterface $diff,
        private readonly PublishingOutlookInterface $outlook
    ) {
    }

    /**
     * Count the changes between what is live and the draft
     *
     * @param VersionInterface $live The regular version in effect
     * @param VersionInterface $draft The menu's draft
     * @param MenuInterface $menu The menu as currently stored
     * @return int
     * @throws \LogicException When either version is a campaign, which holds no tree and no Design, or the draft is
     *     another kind of version, which places nothing
     */
    public function count(VersionInterface $live, VersionInterface $draft, MenuInterface $menu): int
    {
        $liveTree = $live->getTree() ?? throw new \LogicException('A campaign is never what is live.');
        $draftTree = $draft->getTree() ?? throw new \LogicException('A campaign is never a draft.');
        $liveDesign = $live->getDesign() ?? throw new \LogicException('A campaign is never what is live.');
        $draftDesign = $draft->getDesign() ?? throw new \LogicException('A campaign is never a draft.');

        return $this->diff->between($liveTree, $draftTree)->count()
            + ($this->sameDesign($liveDesign, $draftDesign) ? 0 : 1)
            + ($this->outlook->movesMenu($live, $draft, $menu) ? 1 : 0);
    }

    /**
     * Whether two Designs make the same choices
     *
     * @param MenuDesignInterface $one
     * @param MenuDesignInterface $other
     * @return bool
     */
    private function sameDesign(MenuDesignInterface $one, MenuDesignInterface $other): bool
    {
        return $this->ordered($one->toArray()) === $this->ordered($other->toArray());
    }

    /**
     * A Design's choices with every map in key order
     *
     * @param array<array-key,mixed> $choices
     * @return array<array-key, mixed>
     */
    private function ordered(array $choices): array
    {
        ksort($choices);
        foreach ($choices as $key => $choice) {
            if (is_array($choice)) {
                $choices[$key] = $this->ordered($choice);
            }
        }

        return $choices;
    }
}
