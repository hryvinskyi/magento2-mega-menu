<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenuApi\Api\Editing\CategoryGroupViewInterface;

/**
 * A category group of a menu's draft as a screen that edits it reads it
 */
class CategoryGroupView implements CategoryGroupViewInterface
{
    /**
     * @param GroupInDraft $groups
     * @param ShownSubcategories $subcategories
     */
    public function __construct(
        private readonly GroupInDraft $groups,
        private readonly ShownSubcategories $subcategories
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $menuId, string $partId, int $storeId): array
    {
        $found = $this->groups->of($menuId, $partId, $storeId);

        return $this->subcategories->of($found['part']->getValues(), $found['context']);
    }
}
