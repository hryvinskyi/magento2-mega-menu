<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupFields;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;

/**
 * Two columns that fill the width of a panel: a narrow one with the subcategories of the item's category, ending
 * with a link to the category itself, and a wide one left for what the person puts beside them
 */
class CategoriesColumnStart implements SubmenuStartInterface
{
    private const CATEGORIES_WIDTH = 3;

    /**
     * @param KindDescriptionFactoryInterface $kinds
     * @param CategoryGroupFields $group
     */
    public function __construct(
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CategoryGroupFields $group
    ) {
    }

    /**
     * @inheritDoc
     */
    public function parts(): array
    {
        $categories = $this->kinds->startingPart(
            CategoryGroupPart::CODE,
            $this->group->startingBlock() + ['viewAll' => true],
            [],
            true
        );

        return [
            $this->kinds->startingPart(ColumnPart::CODE, ['w' => self::CATEGORIES_WIDTH], [$categories]),
            $this->kinds->startingPart(ColumnPart::CODE, ['w' => ColumnPart::MAX_WIDTH - self::CATEGORIES_WIDTH]),
        ];
    }
}
