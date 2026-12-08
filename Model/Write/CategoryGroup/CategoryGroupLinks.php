<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Block\LinksBlock;
use Hryvinskyi\MegaMenu\Model\Editing\EditingFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\CategoryLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\LinkPart;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\NewPartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\CategoryGroupConversionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * The links a category group becomes when it is cut loose from the catalogue
 *
 * One link per subcategory the group prints in the store view asked about, and nothing of what it leaves out. Each
 * link holds a reference to its category and the title and badge the group typed for that category, in every store
 * view those were typed for — never the name or the address the category has in the store view this was worked out
 * for, which would freeze one shop's words into a menu several shops read.
 *
 * A link stands in a block, and a block stands in a column, so only a group standing in a column becomes a block
 * of links. A group of the bar or of a dropdown would have to become items of the bar instead, which is another
 * feature; here it is refused.
 *
 * The block keeps the fields the group and a block of links both have — its heading, its display rule and the
 * screens it is not shown on — and nothing is stored: the menu changes when the draft holding the links is saved.
 */
class CategoryGroupLinks implements CategoryGroupConversionInterface
{
    private const TITLES = 't';
    private const LINK = 'link';
    private const BADGE = 'badge';

    /**
     * @param GroupInDraft $groups
     * @param ShownSubcategories $subcategories
     * @param GroupReferences $references
     * @param EditingFactoryInterface $editing
     */
    public function __construct(
        private readonly GroupInDraft $groups,
        private readonly ShownSubcategories $subcategories,
        private readonly GroupReferences $references,
        private readonly EditingFactoryInterface $editing
    ) {
    }

    /**
     * @inheritDoc
     */
    public function linksOf(int $menuId, string $partId, int $storeId): NewPartInterface
    {
        $found = $this->groups->of($menuId, $partId, $storeId);
        if ($found['place'] !== Place::Column) {
            throw new InvalidTreeException(
                __('A category group becomes links of its own only inside a column, where a block stands.'),
                $partId
            );
        }
        $group = $found['part']->getValues();

        return $this->editing->part(
            LinksBlock::CODE,
            array_intersect_key($group->toArray(), array_flip(LinksBlock::FIELDS)),
            $this->links($group, $found['context'])
        );
    }

    /**
     * One link per subcategory the group prints
     *
     * @param ValuesInterface $group
     * @param WriteContextInterface $context
     * @return list<NewPartInterface>
     */
    private function links(ValuesInterface $group, WriteContextInterface $context): array
    {
        $overrides = $this->references->overridesOf($group, $context);
        $links = [];
        foreach ($this->subcategories->of($group, $context) as $entry) {
            if ($entry->getLeftOutBy() !== null) {
                continue;
            }
            $links[] = $this->editing->part(
                LinkPart::CODE,
                $this->valuesOf($entry, $overrides[$entry->getCategoryId()] ?? null)
            );
        }

        return $links;
    }

    /**
     * The fields of the link one subcategory becomes: its category, and whatever the group typed for it
     *
     * @param CategoryGroupEntryInterface $entry
     * @param ValuesInterface|null $override what the group typed for that category
     * @return array<string,mixed>
     */
    private function valuesOf(CategoryGroupEntryInterface $entry, ?ValuesInterface $override): array
    {
        $titles = $override?->texts(self::TITLES) ?? [];
        $badge = $override?->text(self::BADGE) ?? '';
        $values = $titles === [] ? [] : [self::TITLES => $titles];
        $values[self::LINK] = [
            ReferenceFields::KIND => CategoryLinkKind::CODE,
            CategoryLinkKind::ID => $entry->getCategoryId(),
        ];

        return $badge === '' ? $values : $values + [self::BADGE => $badge];
    }
}
