<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryOrders;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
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
 * group. Shown as tiles, each entry of the first level carries its category's picture.
 */
class CategoryGroupEntries
{
    private const DEFAULT_ORDER = 'pos';
    private const KIND = 'k';

    /**
     * @param ReferenceResolversInterface $links
     * @param WriteSession $session
     * @param LeftOutLinksInterface $config
     * @param EmptyCategory $empty
     * @param ListedNumber $listed
     * @param ShownTitle $titles
     * @param CategoryOrders $orders
     * @param CategoryLink $categoryLinks
     * @param Keys $keys
     * @param EntryFactoryInterface $writtenEntries
     * @param SubmenuFactoryInterface $writtenSubmenus
     * @param CategoryPicture $pictures
     */
    public function __construct(
        private readonly ReferenceResolversInterface $links,
        private readonly WriteSession $session,
        private readonly LeftOutLinksInterface $config,
        private readonly EmptyCategory $empty,
        private readonly ListedNumber $listed,
        private readonly ShownTitle $titles,
        private readonly CategoryOrders $orders,
        private readonly CategoryLink $categoryLinks,
        private readonly Keys $keys,
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly SubmenuFactoryInterface $writtenSubmenus,
        private readonly CategoryPicture $pictures
    ) {
    }

    /**
     * The entries a group yields; none when its category is not available
     *
     * @param ValuesInterface $group the group's fields
     * @param string $partId the group's part ID
     * @param WriteContextInterface $context
     * @return list<WrittenEntryInterface>
     */
    public function entries(ValuesInterface $group, string $partId, WriteContextInterface $context): array
    {
        $categoryId = $this->rootOf($group, $context);

        return $categoryId === null ? [] : $this->below($group, $partId, $categoryId, $context);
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
        $root = $group->child('root');
        $resolved = $this->links->resolverOf($root->text(self::KIND))->resolve($root, $context);

        return $resolved->isAvailable() ? $resolved->getCategoryId() : null;
    }

    /**
     * The entries a group yields below its category
     *
     * @param ValuesInterface $group the group's fields
     * @param string $partId the group's part ID
     * @param int $categoryId the group's category, as rootOf() answers it
     * @param WriteContextInterface $context
     * @param bool $tiles whether each entry of the first level carries its category's picture
     * @return list<WrittenEntryInterface>
     */
    public function below(
        ValuesInterface $group,
        string $partId,
        int $categoryId,
        WriteContextInterface $context,
        bool $tiles = false
    ): array {
        $overrides = $this->overrides($group, $context);

        return $this->level($group, $partId, $categoryId, $group->number('depth', 1), $overrides, $context, $tiles);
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
     * @return list<WrittenEntryInterface>
     */
    private function level(
        ValuesInterface $group,
        string $partId,
        int $parentId,
        int $depth,
        array $overrides,
        WriteContextInterface $context,
        bool $tiles = false
    ): array {
        $shown = [];
        $titles = [];
        foreach ($this->session->childrenOf($context->getStoreId(), $parentId) as $category) {
            $override = $overrides[$category->getId()] ?? null;
            if ($this->isLeftOut($group, $category, $override, $context)) {
                continue;
            }
            $shown[] = $category;
            $titles[$category->getId()] = $this->titles->of(
                $override?->texts('t') ?? [],
                $context->getStoreCode(),
                $category->getName()
            );
        }
        $sorted = $this->orders->get($group->text('sort', self::DEFAULT_ORDER))->sort($shown, $titles, $context);
        $limit = $group->number('max');
        if ($limit > 0) {
            $sorted = array_slice($sorted, 0, $limit);
        }

        $entries = [];
        foreach ($sorted as $category) {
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
                $tiles ? $this->pictures->of($category, $title, $context->getStoreId()) : null
            );
        }

        return $entries;
    }

    /**
     * Whether the group leaves a category out
     *
     * @param ValuesInterface $group
     * @param CategoryFactInterface $category
     * @param ValuesInterface|null $override
     * @param WriteContextInterface $context
     * @return bool
     */
    private function isLeftOut(
        ValuesInterface $group,
        CategoryFactInterface $category,
        ?ValuesInterface $override,
        WriteContextInterface $context
    ): bool {
        return ($this->config->respectsIncludeInMenu() && !$category->isInMenu())
            || ($group->flag('hideEmpty') && $this->empty->isEmpty($context->getStoreId(), $category->getId()))
            || ($override?->flag('hide') ?? false)
            || ($group->flag('rest') && in_array($category->getId(), $this->session->barCategoryIds(), true));
    }

    /**
     * The group's overrides by the category each names
     *
     * @param ValuesInterface $group
     * @param WriteContextInterface $context
     * @return array<int, ValuesInterface>
     */
    private function overrides(ValuesInterface $group, WriteContextInterface $context): array
    {
        $overrides = [];
        foreach ($group->children('ov') as $override) {
            $reference = $override->child('cat');
            $categoryId = $this->links->resolverOf($reference->text(self::KIND))->resolve($reference, $context)
                ->getCategoryId();
            if ($categoryId !== null) {
                $overrides[$categoryId] = $override;
            }
        }

        return $overrides;
    }
}
