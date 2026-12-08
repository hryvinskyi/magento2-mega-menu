<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Editing\EditingFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LeftOutReason;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * Every subcategory a category group considers, in the catalogue's order, with the title it will print and the rule
 * that leaves it out
 *
 * The categories are the catalogue's own children of the group's category, in the catalogue's order, so a person
 * editing the group reads them as they stand in the catalogue rather than in the order the group prints them. The
 * first level alone: what opens under an entry of a group of two levels follows the same rules again, which a
 * screen that edits the group does not show.
 *
 * A subcategory is left out by one of the group's rules, or because it falls beyond the number of subcategories
 * the group shows at most — which can only be known once the ones no rule leaves out stand in the group's own
 * order.
 */
class ShownSubcategories
{
    private const TITLES = 't';
    private const BADGE = 'badge';

    /**
     * @param WriteSession $session
     * @param GroupReferences $references
     * @param LeftOutCategories $leftOut
     * @param PrintedCategories $printed
     * @param ShownTitle $titles
     * @param EditingFactoryInterface $editing
     */
    public function __construct(
        private readonly WriteSession $session,
        private readonly GroupReferences $references,
        private readonly LeftOutCategories $leftOut,
        private readonly PrintedCategories $printed,
        private readonly ShownTitle $titles,
        private readonly EditingFactoryInterface $editing
    ) {
    }

    /**
     * The subcategories a group considers, in the catalogue's order
     *
     * @param ValuesInterface $group the group's fields
     * @param WriteContextInterface $context
     * @return list<CategoryGroupEntryInterface> Empty when the store view does not have the group's category
     */
    public function of(ValuesInterface $group, WriteContextInterface $context): array
    {
        $categoryId = $this->references->rootOf($group, $context);
        if ($categoryId === null) {
            return [];
        }
        $overrides = $this->references->overridesOf($group, $context);
        $considered = $this->session->childrenOf($context->getStoreId(), $categoryId);
        $own = [];
        $titles = [];
        $reasons = [];
        $candidates = [];
        foreach ($considered as $category) {
            $id = $category->getId();
            $override = $overrides[$id] ?? null;
            $own[$id] = $this->titles->of($override?->texts(self::TITLES) ?? [], $context->getStoreCode(), '');
            $titles[$id] = $own[$id] === '' ? $category->getName() : $own[$id];
            $reasons[$id] = $this->leftOut->reasonFor($group, $category, $override, $context);
            if ($reasons[$id] === null) {
                $candidates[] = $category;
            }
        }
        $printed = array_map(
            static fn (CategoryFactInterface $category): int => $category->getId(),
            $this->printed->of($group, $candidates, $titles, $context)
        );

        return array_map(
            fn (CategoryFactInterface $category): CategoryGroupEntryInterface => $this->editing->entry(
                $category->getId(),
                $titles[$category->getId()] ?? $category->getName(),
                $own[$category->getId()] ?? '',
                ($overrides[$category->getId()] ?? null)?->text(self::BADGE) ?? '',
                $this->reasonOf($reasons[$category->getId()] ?? null, $printed, $category->getId())
            ),
            $considered
        );
    }

    /**
     * The rule that leaves a subcategory out: a rule of the group, else the number it shows at most
     *
     * @param LeftOutReason|null $reason the rule of the group that leaves it out, null when none does
     * @param list<int> $printed the categories the group prints
     * @param int $categoryId
     * @return LeftOutReason|null Null for a subcategory the group prints
     */
    private function reasonOf(?LeftOutReason $reason, array $printed, int $categoryId): ?LeftOutReason
    {
        if ($reason !== null) {
            return $reason;
        }

        return in_array($categoryId, $printed, true) ? null : LeftOutReason::BeyondTheLimit;
    }
}
