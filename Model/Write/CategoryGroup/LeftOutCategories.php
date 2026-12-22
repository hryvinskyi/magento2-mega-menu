<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LeftOutReason;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Which rule of a category group leaves one of the subcategories it considers out of the menu
 *
 * Four rules, in the order they are asked: the catalogue keeps the category out of menus while the shop respects
 * that; nothing can be bought in it and the group leaves such categories out; the group itself marks it as left
 * out; a part of the bar links to it and the group holds the categories the bar does not. The first that answers
 * is the one shown to a person, so the order is the order a person would read them in: the catalogue's own
 * setting before the group's.
 *
 * A group that prints a category answers nothing here. The write asks only whether a category is left out; the
 * screen that edits the group asks which rule leaves it out, and both read the same rules.
 */
class LeftOutCategories
{
    /**
     * @param LeftOutLinksInterface $config
     * @param EmptyCategory $empty
     * @param WriteSession $session
     */
    public function __construct(
        private readonly LeftOutLinksInterface $config,
        private readonly EmptyCategory $empty,
        private readonly WriteSession $session
    ) {
    }

    /**
     * Whether the catalogue allows a group to include the category
     *
     * @param CategoryFactInterface $category
     * @return bool
     */
    public function isIncluded(CategoryFactInterface $category): bool
    {
        return $category->isInMenu() || !$this->config->respectsIncludeInMenu();
    }

    /**
     * The rule that leaves a category out of a group
     *
     * @param ValuesInterface $group the group's fields
     * @param CategoryFactInterface $category one of the categories the group considers
     * @param ValuesInterface|null $override what the group typed for that category, null when it typed nothing
     * @param WriteContextInterface $context
     * @return LeftOutReason|null Null when the group prints the category
     */
    public function reasonFor(
        ValuesInterface $group,
        CategoryFactInterface $category,
        ?ValuesInterface $override,
        WriteContextInterface $context
    ): ?LeftOutReason {
        if (!$this->isIncluded($category)) {
            return LeftOutReason::NotInMenus;
        }
        if ($group->flag('hideEmpty') && $this->empty->isEmpty($context->getStoreId(), $category->getId())) {
            return LeftOutReason::NothingToBuy;
        }
        if ($override?->flag('hide') ?? false) {
            return LeftOutReason::LeftOutByHand;
        }
        if ($group->flag('rest') && in_array($category->getId(), $this->session->barCategoryIds(), true)) {
            return LeftOutReason::HasItemOfItsOwn;
        }

        return null;
    }

    /**
     * Whether a group leaves a category out
     *
     * @param ValuesInterface $group
     * @param CategoryFactInterface $category
     * @param ValuesInterface|null $override
     * @param WriteContextInterface $context
     * @return bool
     */
    public function leavesOut(
        ValuesInterface $group,
        CategoryFactInterface $category,
        ?ValuesInterface $override,
        WriteContextInterface $context
    ): bool {
        return $this->reasonFor($group, $category, $override, $context) !== null;
    }
}
