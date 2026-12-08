<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The categories a category group names, read in one store view: the category it holds the subcategories of, and
 * the categories it typed something of its own for
 *
 * Both are references rather than identifiers of the shop, so a group travels between shops and still follows the
 * catalogue: a reference answers what it leads to in the store view being written, or nothing where that store
 * view does not have it.
 */
class GroupReferences
{
    private const ROOT = 'root';
    private const OVERRIDES = 'ov';
    private const CATEGORY = 'cat';
    private const KIND = 'k';

    /**
     * @param ReferenceResolversInterface $links
     */
    public function __construct(private readonly ReferenceResolversInterface $links)
    {
    }

    /**
     * The category whose subcategories a group holds
     *
     * @param ValuesInterface $group the group's fields
     * @param WriteContextInterface $context
     * @return int|null Null when the store view does not have the category, or does not show it
     */
    public function rootOf(ValuesInterface $group, WriteContextInterface $context): ?int
    {
        $root = $group->child(self::ROOT);
        $resolved = $this->links->resolverOf($root->text(self::KIND))->resolve($root, $context);

        return $resolved->isAvailable() ? $resolved->getCategoryId() : null;
    }

    /**
     * What a group typed for single categories, by the category each entry names
     *
     * A group may give a subcategory a title of its own, a badge or a mark that leaves it out, without ceasing to
     * follow the catalogue: what is typed is held against a reference to the category rather than against its
     * place in a list, so a category moved in the catalogue keeps what was typed for it. An entry whose reference
     * answers no category is left out: there is no category for it to be about.
     *
     * @param ValuesInterface $group the group's fields
     * @param WriteContextInterface $context
     * @return array<int,ValuesInterface> category ID → what the group typed for it
     */
    public function overridesOf(ValuesInterface $group, WriteContextInterface $context): array
    {
        $overrides = [];
        foreach ($group->children(self::OVERRIDES) as $override) {
            $reference = $override->child(self::CATEGORY);
            $categoryId = $this->links->resolverOf($reference->text(self::KIND))->resolve($reference, $context)
                ->getCategoryId();
            if ($categoryId !== null) {
                $overrides[$categoryId] = $override;
            }
        }

        return $overrides;
    }
}
