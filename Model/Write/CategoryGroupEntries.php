<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\GroupReferences;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\LeftOutCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\PrintedCategories;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\SubmenuFactoryInterface;

/**
 * The entries of a category group: the active subcategories of its category, as one store view shows them
 *
 * Left out: a category whose own "Include in Menu" is No while the shop respects it; an empty category when the
 * group leaves out categories without products; a category the group's overrides mark `hide`; with `rest`, every
 * category an item at the top level links to. The rest is put in the group's order, cut to its limit, and shown
 * under the title and badge its override gives it. With two levels each entry holds a dropdown of its own
 * subcategories, chosen by the same rules. An entry's key is `<group's part ID>:<category ID>`; its part is the
 * group. Shown as tiles, each entry of the first level carries its category's picture. A group standing among links
 * gives each entry of the first level, which stands where the group stands, the group's own design.
 */
class CategoryGroupEntries
{
    /**
     * @param WriteSession $session
     * @param GroupReferences $references
     * @param LeftOutCategories $leftOut
     * @param PrintedCategories $printed
     * @param ListedNumber $listed
     * @param ShownTitle $titles
     * @param CategoryLink $categoryLinks
     * @param Keys $keys
     * @param EntryFactoryInterface $writtenEntries
     * @param SubmenuFactoryInterface $writtenSubmenus
     * @param CategoryPicture $pictures
     * @param Screens $screens
     */
    public function __construct(
        private readonly WriteSession $session,
        private readonly GroupReferences $references,
        private readonly LeftOutCategories $leftOut,
        private readonly PrintedCategories $printed,
        private readonly ListedNumber $listed,
        private readonly ShownTitle $titles,
        private readonly CategoryLink $categoryLinks,
        private readonly Keys $keys,
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly SubmenuFactoryInterface $writtenSubmenus,
        private readonly CategoryPicture $pictures,
        private readonly Screens $screens
    ) {
    }

    /**
     * The entries a group yields; none when its category is not available
     *
     * @param ValuesInterface $group the group's fields
     * @param string $partId the group's part ID
     * @param WriteContextInterface $context
     * @param WrittenDesignInterface|null $design the group's own design, which each entry of the first level carries
     * @return list<WrittenEntryInterface>
     */
    public function entries(
        ValuesInterface $group,
        string $partId,
        WriteContextInterface $context,
        ?WrittenDesignInterface $design = null
    ): array {
        $categoryId = $this->rootOf($group, $context);

        return $categoryId === null ? [] : $this->below(
            $group,
            $partId,
            $categoryId,
            $context,
            design: $design,
            hidden: $this->screens->hidden($group, 'hide')
        );
    }

    /**
     * The category whose subcategories a group holds
     *
     * @param ValuesInterface $group the group's fields
     * @param WriteContextInterface $context
     * @return int|null Null when the category is not available
     */
    public function rootOf(ValuesInterface $group, WriteContextInterface $context): ?int
    {
        return $this->references->rootOf($group, $context);
    }

    /**
     * The entries a group yields below its category
     *
     * @param ValuesInterface $group the group's fields
     * @param string $partId the group's part ID
     * @param int $categoryId the group's category, as rootOf() answers it
     * @param WriteContextInterface $context
     * @param bool $tiles whether each entry of the first level carries its category's picture
     * @param WrittenDesignInterface|null $design the own design each entry of the first level carries
     * @param array<string,list<string>> $hidden screens hidden on the entries when there is no block wrapper
     * @return list<WrittenEntryInterface>
     */
    public function below(
        ValuesInterface $group,
        string $partId,
        int $categoryId,
        WriteContextInterface $context,
        bool $tiles = false,
        ?WrittenDesignInterface $design = null,
        array $hidden = []
    ): array {
        $overrides = $this->references->overridesOf($group, $context);
        $depth = $group->number('depth', 1);

        return $this->level($group, $partId, $categoryId, $depth, $overrides, $context, $tiles, $design, $hidden);
    }

    /**
     * The entries of one level below a category
     *
     * @param ValuesInterface $group
     * @param string $partId
     * @param int $parentId
     * @param int $depth how many levels are left, this one included
     * @param array<int,ValuesInterface> $overrides category ID → its override
     * @param WriteContextInterface $context
     * @param bool $tiles whether each entry carries its category's picture
     * @param WrittenDesignInterface|null $design the own design each entry carries
     * @param array<string,list<string>> $hidden screens hidden on this level
     * @return list<WrittenEntryInterface>
     */
    private function level(
        ValuesInterface $group,
        string $partId,
        int $parentId,
        int $depth,
        array $overrides,
        WriteContextInterface $context,
        bool $tiles = false,
        ?WrittenDesignInterface $design = null,
        array $hidden = []
    ): array {
        $shown = [];
        $titles = [];
        foreach ($this->session->childrenOf($context->getStoreId(), $parentId) as $category) {
            $override = $overrides[$category->getId()] ?? null;
            if ($this->leftOut->leavesOut($group, $category, $override, $context)) {
                continue;
            }
            $shown[] = $category;
            $titles[$category->getId()] = $this->titles->of(
                $override?->texts('t') ?? [],
                $context->getStoreCode(),
                $category->getName()
            );
        }
        $entries = [];
        foreach ($this->printed->of($group, $shown, $titles, $context) as $category) {
            $below = $depth > 1
                ? $this->level($group, $partId, $category->getId(), $depth - 1, $overrides, $context)
                : [];
            $title = $titles[$category->getId()];
            $entries[] = $this->writtenEntries->entry(
                $this->keys->ofCategory($partId, $category->getId(), $context),
                $partId,
                $title,
                $this->categoryLinks->of($category),
                $below === [] ? null : $this->writtenSubmenus->dropdown($below),
                ($overrides[$category->getId()] ?? null)?->text('badge') ?? '',
                false,
                $group->flag('count') ? $this->listed->of($context->getStoreId(), $category->getId()) : null,
                $tiles ? $this->pictures->of($category, $title, $context->getStoreId()) : null,
                '',
                $hidden,
                $design
            );
        }

        return $entries;
    }
}
