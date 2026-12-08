<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupEntries;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupFields;
use Hryvinskyi\MegaMenu\Model\Write\CategoryLink;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\Screens;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;

/**
 * A category group standing in a column: the subcategories of its category, with what only the block form shows
 *
 * Its entries follow the rules of every category group. Beside them it carries a heading — the title typed for it,
 * else the name of its category — and, with `viewAll`, a link to the category itself under the category's name,
 * with the number its page lists when the group shows numbers. A group over the store view's root category has no
 * such link and no name to fall back on: that category has no page of its own. Shown as tiles (`show`), each entry
 * carries its category's picture. Its value `show` is `links` or `tiles`. A group left with no entry is left out.
 */
class CategoryGroupBlock implements BlockKindInterface
{
    private const CODE = 'cats';
    private const SHOW = 'show';
    private const LINKS = 'links';
    private const TILES = 'tiles';

    /**
     * @param CategoryGroupFields $fields
     * @param CategoryGroupEntries $groups
     * @param WriteSession $session
     * @param ListedNumber $listed
     * @param ShownTitle $titles
     * @param CategoryLink $categoryLinks
     * @param Screens $screens
     * @param Keys $keys
     * @param BlockFactoryInterface $writtenBlocks
     * @param EntryFactoryInterface $writtenEntries
     * @param KindDescriptionFactoryInterface $kinds
     */
    public function __construct(
        private readonly CategoryGroupFields $fields,
        private readonly CategoryGroupEntries $groups,
        private readonly WriteSession $session,
        private readonly ListedNumber $listed,
        private readonly ShownTitle $titles,
        private readonly CategoryLink $categoryLinks,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly BlockFactoryInterface $writtenBlocks,
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly KindDescriptionFactoryInterface $kinds
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function check(PartInterface $part, string $path): void
    {
        $this->fields->check($part->getValues(), $path);
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        return $this->kinds->block(
            self::CODE,
            (string)__('Subcategories of a category'),
            CategoryGroupFields::ICON,
            $this->fields->describe()
        );
    }

    /**
     * @inheritDoc
     */
    public function getOptionalReferences(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function write(PartInterface $part, WriteContextInterface $context): ?WrittenBlockInterface
    {
        $values = $part->getValues();
        $categoryId = $this->groups->rootOf($values, $context);
        if ($categoryId === null) {
            return null;
        }
        $show = $values->text(self::SHOW, self::LINKS);
        $entries = $this->groups->below($values, $part->getId(), $categoryId, $context, $show === self::TILES);
        if ($entries === []) {
            return null;
        }
        $category = $this->session->category($context->getStoreId(), $categoryId);

        return $this->writtenBlocks->block(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            self::CODE,
            $this->titles->of($values->texts('t'), $context->getStoreCode(), $category?->getName() ?? ''),
            $entries,
            $category !== null && $values->flag('viewAll') ? $this->all($values, $part, $category, $context) : null,
            null,
            null,
            [self::SHOW => $show],
            $this->screens->hidden($values, 'hide')
        );
    }

    /**
     * The link to the group's category itself
     *
     * @param ValuesInterface $values
     * @param PartInterface $part
     * @param CategoryFactInterface $category
     * @param WriteContextInterface $context
     * @return WrittenEntryInterface
     */
    private function all(
        ValuesInterface $values,
        PartInterface $part,
        CategoryFactInterface $category,
        WriteContextInterface $context
    ): WrittenEntryInterface {
        return $this->writtenEntries->entry(
            $this->keys->ofCategory($part->getId(), $category->getId(), $context),
            $part->getId(),
            $category->getName(),
            $this->categoryLinks->of($category),
            null,
            '',
            false,
            $values->flag('count') ? $this->listed->of($context->getStoreId(), $category->getId()) : null
        );
    }
}
