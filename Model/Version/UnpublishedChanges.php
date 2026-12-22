<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * How many changes publishing a menu's stored draft would make to what is live now
 */
class UnpublishedChanges
{
    /**
     * @param DraftStoreInterface $drafts
     * @param CurrentRegular $current
     * @param MenuRepositoryInterface $menus
     * @param DraftDifference $difference
     */
    public function __construct(
        private readonly DraftStoreInterface $drafts,
        private readonly CurrentRegular $current,
        private readonly MenuRepositoryInterface $menus,
        private readonly DraftDifference $difference
    ) {
    }

    /**
     * Count the changes of a menu's draft
     *
     * @param int $menuId
     * @return int|null Null for a menu never published, whose whole draft goes live
     * @throws NoSuchEntityException When a published menu, or its draft, is gone
     */
    public function of(int $menuId): ?int
    {
        $regular = $this->current->of($menuId);
        if ($regular === null) {
            return null;
        }
        $draft = $this->drafts->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));

        return $this->difference->count($regular, $draft, $this->menus->get($menuId));
    }
}
