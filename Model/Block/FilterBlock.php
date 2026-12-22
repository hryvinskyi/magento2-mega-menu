<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValueFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValuesReaderInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StockDisplayInterface;
use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\ReferencedCategory;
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
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FilterValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\LinkFactoryInterface;

/**
 * Filter links: a link for each value of one attribute (`attr`) that a product listed in a category (`cat`) has
 *
 * The values are those of the products the category's page lists — only the products in stock where the shop keeps
 * out-of-stock products off its category pages. Each link is named by the value's label in the store view and leads
 * to the category's page narrowed to the value: the category's address with `<attribute code>=<option ID>` in its
 * query, after any query the address already has. With `count` a link carries how many products have the value;
 * shown as swatches (`show`) it carries the value's swatch. Its values are `show` and `attribute`, the code.
 *
 * Left out when the category is not available or has no page of its own (the store view's root category), when
 * the attribute does not exist or is not used in layered navigation, and when no listed product has a value.
 */
class FilterBlock implements BlockKindInterface
{
    private const CODE = 'filter';

    /**
     * The glyph a screen draws the block's rows with
     */
    private const ICON = 'filter_alt';
    private const FIELDS = ['t', 'attr', 'cat', 'show', 'count', 'cond', 'hide'];
    private const ATTRIBUTE = 'attr';
    private const CATEGORY = 'cat';
    private const CATEGORY_KINDS = ['cat', 'root', 'tab'];
    private const SHOW = 'show';
    private const LINKS = 'links';
    private const SWATCHES = 'swatches';
    private const ATTRIBUTE_LENGTH = 60;

    /**
     * @param FieldChecker $fields
     * @param ReferencedCategory $categories
     * @param WriteSession $session
     * @param AttributeValuesReaderInterface $values
     * @param StockDisplayInterface $stock
     * @param ShownTitle $titles
     * @param Screens $screens
     * @param Keys $keys
     * @param BlockFactoryInterface $writtenBlocks
     * @param EntryFactoryInterface $writtenEntries
     * @param LinkFactoryInterface $writtenLinks
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     * @param CommonFields $common
     * @param DesignFields $design
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly ReferencedCategory $categories,
        private readonly WriteSession $session,
        private readonly AttributeValuesReaderInterface $values,
        private readonly StockDisplayInterface $stock,
        private readonly ShownTitle $titles,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly BlockFactoryInterface $writtenBlocks,
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly LinkFactoryInterface $writtenLinks,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CommonFields $common,
        private readonly DesignFields $design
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
        $values = $part->getValues();
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->required($values, self::ATTRIBUTE, $path);
        $this->fields->required($values, self::CATEGORY, $path);
        $this->fields->text($values, self::ATTRIBUTE, self::ATTRIBUTE_LENGTH, $path);
        if (!preg_match(FilterValuesInterface::ATTRIBUTE_PATTERN, $values->text(self::ATTRIBUTE))) {
            throw new InvalidTreeException(
                __('An attribute code is a lower-case letter, then lower-case letters, digits or "_".'),
                $path . '.' . self::ATTRIBUTE
            );
        }
        $this->fields->reference($values, self::CATEGORY, self::CATEGORY_KINDS, $path);
        $this->fields->titles($values, 't', $path);
        $this->fields->oneOf($values, self::SHOW, [self::LINKS, self::SWATCHES], $path);
        $this->fields->flag($values, 'count', $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        if ($part->getChildren() !== []) {
            throw new InvalidTreeException(__('Filter links hold no parts.'), $path . '.kids');
        }
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $links = (string)__('Filter links');

        return $this->kinds->block(
            self::CODE,
            $links,
            self::ICON,
            [
                $this->descriptions->titles('t', (string)__('Heading'), $links),
                $this->descriptions->text(
                    self::ATTRIBUTE,
                    (string)__('Code of the attribute'),
                    $links,
                    self::ATTRIBUTE_LENGTH,
                    true,
                    help: (string)__('Attributes that are used in layered navigation.')
                ),
                $this->descriptions->reference(
                    self::CATEGORY,
                    (string)__('Category the links lead into'),
                    $links,
                    self::CATEGORY_KINDS,
                    true
                ),
                $this->descriptions->choice(self::SHOW, (string)__('Shown as'), $links, [
                    $this->descriptions->option(self::LINKS, (string)__('Links')),
                    $this->descriptions->option(self::SWATCHES, (string)__('Swatches')),
                ]),
                $this->descriptions->flag('count', (string)__('Show the number of products'), $links),
                ...$this->common->whenShown(),
            ],
            null,
            [],
            $this->design->ofBlock(true, true)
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
        $categoryId = $this->categories->of($values->child(self::CATEGORY), $context);
        $category = $categoryId === null ? null : $this->session->category($context->getStoreId(), $categoryId);
        if ($category === null) {
            return null;
        }
        $attribute = $values->text(self::ATTRIBUTE);
        $entries = [];
        foreach ($this->values->valuesIn(
            $context->getStoreId(),
            $category->getId(),
            $attribute,
            $this->stock->hidesOutOfStock()
        ) as $value) {
            $entries[] = $this->entry($values, $part, $value, $category->getUrl(), $context);
        }
        if ($entries === []) {
            return null;
        }

        return $this->writtenBlocks->block(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            self::CODE,
            $this->titles->of($values->texts('t'), $context->getStoreCode(), ''),
            $entries,
            null,
            null,
            null,
            [self::SHOW => $values->text(self::SHOW, self::LINKS), 'attribute' => $attribute],
            $this->screens->hidden($values, 'hide'),
            [],
            null
        );
    }

    /**
     * The link to the category's page narrowed to one value
     *
     * @param ValuesInterface $values the block's fields
     * @param PartInterface $part
     * @param AttributeValueFactInterface $value
     * @param string $categoryUrl
     * @param WriteContextInterface $context
     * @return WrittenEntryInterface
     */
    private function entry(
        ValuesInterface $values,
        PartInterface $part,
        AttributeValueFactInterface $value,
        string $categoryUrl,
        WriteContextInterface $context
    ): WrittenEntryInterface {
        $query = rawurlencode($values->text(self::ATTRIBUTE)) . '=' . $value->getOptionId();

        return $this->writtenEntries->entry(
            $this->keys->ofOption($part->getId(), $value->getOptionId(), $context),
            $part->getId(),
            $value->getLabel(),
            $this->writtenLinks->link($categoryUrl . (str_contains($categoryUrl, '?') ? '&' : '?') . $query),
            null,
            '',
            false,
            $values->flag('count') ? $value->getCount() : null,
            null,
            $values->text(self::SHOW, self::LINKS) === self::SWATCHES ? $value->getSwatch() : '',
            [],
            null
        );
    }
}
