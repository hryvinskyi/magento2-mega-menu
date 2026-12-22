<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * What publishing a menu's draft stores as its next regular version, now or at a set time
 *
 * A draft matching the effective tree, Design and placement is refused. Between a scheduled start and the minute
 * job the effective placement comes from the scheduled version. A menu never published accepts even an empty draft.
 * The caller holds the menu lock until the new version is stored with the next number.
 */
class DraftToPublish
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param DraftStoreInterface $drafts
     * @param RegularStoreInterface $regulars
     * @param TreeParserInterface $parser
     * @param DraftDifference $difference
     * @param LiveVersionRule $rule
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly DraftStoreInterface $drafts,
        private readonly RegularStoreInterface $regulars,
        private readonly TreeParserInterface $parser,
        private readonly DraftDifference $difference,
        private readonly LiveVersionRule $rule
    ) {
    }

    /**
     * Read the draft under the menu lock before replacing any pending publication.
     *
     * @param int $menuId
     * @param int|null $revision The reviewed revision, or null to use the current draft
     * @return VersionInterface
     * @throws NoSuchEntityException When the menu has no draft
     * @throws StaleDraftException When the draft has changed since review
     */
    public function read(int $menuId, ?int $revision): VersionInterface
    {
        $draft = $this->drafts->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        if ($revision !== null && $revision !== $draft->getRevision()) {
            throw new StaleDraftException(
                __('The draft of menu %1 has been saved by someone else since it was read.', $menuId)
            );
        }

        return $draft;
    }

    /**
     * Prepare the checked draft once the pending version has released its number.
     *
     * @param VersionInterface $draft
     * @param string $now UTC `Y-m-d H:i:s`: what is in effect then is what the draft is compared with
     * @return array{tree: string, design: MenuDesignInterface, placement: MenuPlacementInterface, number: int} The
     *     tree in its stored form, the Design, where the menu is placed, and the version's number
     * @throws NoSuchEntityException When the menu does not exist
     * @throws NothingToPublishException When the draft makes no change to the regular version in effect
     */
    public function of(VersionInterface $draft, string $now): array
    {
        $menuId = $draft->getMenuId();
        $menu = $this->menus->get($menuId);
        $regulars = $this->regulars->regularsOf($menuId);
        $tree = $draft->getTree()
            ?? throw new \LogicException(sprintf('The draft of menu %d holds no tree.', $menuId));
        $design = $draft->getDesign()
            ?? throw new \LogicException(sprintf('The draft of menu %d holds no Design.', $menuId));
        $placement = $draft->getPlacement()
            ?? throw new \LogicException(sprintf('The draft of menu %d places it nowhere.', $menuId));
        $live = $this->rule->regularInEffect($regulars, $now);
        if ($live !== null && $this->difference->count($live, $draft, $menu) === 0) {
            throw new NothingToPublishException(
                __('The draft of “%1” does not differ from what is live: nothing to publish.', $menu->getName())
            );
        }

        return [
            'tree' => $this->parser->print($tree),
            'design' => $design,
            'placement' => $placement,
            'number' => $this->nextNumber($regulars),
        ];
    }

    /**
     * The number after the highest a menu's regular versions have
     *
     * @param list<VersionInterface> $regulars
     * @return int
     */
    private function nextNumber(array $regulars): int
    {
        $highest = 0;
        foreach ($regulars as $regular) {
            $highest = max($highest, (int)$regular->getNumber());
        }

        return $highest + 1;
    }
}
