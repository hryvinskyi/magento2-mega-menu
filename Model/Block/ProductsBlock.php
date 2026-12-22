<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\TabLinkKind;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\CategoryLink;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\ReferencedCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\Screens;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;
use Magento\Catalog\Model\Product;

/**
 * A few products of a category (`cat`), chosen by a product source (`src`), at most `n` of them (1 to 4)
 *
 * It names the products and nothing else: their names, pictures and prices are read when the menu is printed, so
 * that a price is the visitor's own. Its values are `source`, the source's code, and `ids`, the products best first.
 * It carries the cache tag the platform cleans when one of the products changes, for each of them, and the bare
 * product tag the platform cleans when every product may have changed (a full reindex of prices, a catalogue price
 * rule applied), so whatever prints a price from it is rebuilt then. Inside a tab, reading the tab's category, it
 * carries a link to that category with the number of products its page lists.
 *
 * A block whose source chooses no product stays, with its heading and no ids: whoever prints it says that there is
 * nothing to show yet, and the bare product tag has it written again once products change. Left out when the category
 * is not available.
 */
class ProductsBlock implements BlockKindInterface
{
    /**
     * The code a products block names itself with, as the `k` field of a part holds it
     */
    public const CODE = 'products';

    /**
     * The glyph a screen draws the block's rows with
     */
    private const ICON = 'shopping_bag';
    private const FIELDS = ['t', 'src', 'cat', 'n', 'cond', 'hide'];
    private const SOURCE = 'src';
    private const CATEGORY = 'cat';
    private const CATEGORY_KINDS = ['cat', 'root', 'tab'];
    private const NUMBER = 'n';
    private const MIN_PRODUCTS = 1;
    private const MAX_PRODUCTS = 4;

    /**
     * How many products a new block shows, and where they come from until a person picks a category
     */
    private const STARTING_NUMBER = 2;
    private const WHOLE_CATALOGUE = ['k' => 'root'];

    /**
     * @param FieldChecker $fields
     * @param ProductSources $sources
     * @param ReferencedCategory $categories
     * @param WriteSession $session
     * @param ListedNumber $listed
     * @param ShownTitle $titles
     * @param CategoryLink $categoryLinks
     * @param Screens $screens
     * @param Keys $keys
     * @param BlockFactoryInterface $writtenBlocks
     * @param EntryFactoryInterface $writtenEntries
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     * @param CommonFields $common
     * @param DesignFields $design
     * @param string $startingSource The source a new block shows; one no source has, or none, is the first source
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly ProductSources $sources,
        private readonly ReferencedCategory $categories,
        private readonly WriteSession $session,
        private readonly ListedNumber $listed,
        private readonly ShownTitle $titles,
        private readonly CategoryLink $categoryLinks,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly BlockFactoryInterface $writtenBlocks,
        private readonly EntryFactoryInterface $writtenEntries,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CommonFields $common,
        private readonly DesignFields $design,
        private readonly string $startingSource = ''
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
        foreach ([self::SOURCE, self::CATEGORY, self::NUMBER] as $required) {
            $this->fields->required($values, $required, $path);
        }
        $this->fields->text($values, self::SOURCE, 255, $path);
        if (!$this->sources->has($values->text(self::SOURCE))) {
            throw new InvalidTreeException(
                __('No product source has the code "%1".', $values->text(self::SOURCE)),
                $path . '.' . self::SOURCE
            );
        }
        $this->fields->reference($values, self::CATEGORY, self::CATEGORY_KINDS, $path);
        $this->fields->number($values, self::NUMBER, self::MIN_PRODUCTS, self::MAX_PRODUCTS, $path);
        $this->fields->titles($values, 't', $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        if ($part->getChildren() !== []) {
            throw new InvalidTreeException(__('A products block holds no parts.'), $path . '.kids');
        }
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $products = (string)__('Products');

        return $this->kinds->block(
            self::CODE,
            $products,
            self::ICON,
            [
                $this->descriptions->titles('t', (string)__('Heading'), $products),
                $this->descriptions->choice(
                    self::SOURCE,
                    (string)__('Products shown'),
                    $products,
                    $this->sourceChoices(),
                    true
                ),
                $this->descriptions->reference(
                    self::CATEGORY,
                    (string)__('Category they come from'),
                    $products,
                    self::CATEGORY_KINDS,
                    true
                ),
                $this->descriptions->number(
                    self::NUMBER,
                    (string)__('How many'),
                    $products,
                    self::MIN_PRODUCTS,
                    self::MAX_PRODUCTS,
                    true
                ),
                ...$this->common->whenShown(),
            ],
            null,
            $this->startingValues(),
            $this->design->ofBlock(true, false)
        );
    }

    /**
     * The values a new block starts with: a whole block, headed by what it shows, that a person only adjusts
     *
     * Without a source of products the block cannot be whole, and starts with what it can.
     *
     * @return array<string, mixed>
     */
    private function startingValues(): array
    {
        $source = $this->sources->preferred($this->startingSource);
        $starting = [self::CATEGORY => self::WHOLE_CATALOGUE, self::NUMBER => self::STARTING_NUMBER];

        return $source === null ? $starting : [
            't' => ['*' => $source->getLabel()],
            self::SOURCE => $source->getCode(),
        ] + $starting;
    }

    /**
     * The ways of choosing products the shop has, as the ways themselves name them
     *
     * @return list<FieldChoiceInterface>
     */
    private function sourceChoices(): array
    {
        return array_map(
            fn (ProductSourceInterface $source): FieldChoiceInterface => $this->descriptions->option(
                $source->getCode(),
                $source->getLabel()
            ),
            $this->sources->all()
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
        $reference = $values->child(self::CATEGORY);
        $categoryId = $this->categories->of($reference, $context);
        if ($categoryId === null) {
            return null;
        }
        $source = $values->text(self::SOURCE);
        $ids = $this->sources->get($source)->productIds($context, $categoryId, $values->number(self::NUMBER));
        $tags = array_map(static fn (int $id): string => Product::CACHE_TAG . '_' . $id, $ids);
        $tags[] = Product::CACHE_TAG;

        return $this->writtenBlocks->block(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            self::CODE,
            $this->titles->of($values->texts('t'), $context->getStoreCode(), ''),
            [],
            $reference->text('k') === TabLinkKind::CODE ? $this->all($part, $categoryId, $context) : null,
            null,
            null,
            ['source' => $source, 'ids' => $ids],
            $this->screens->hidden($values, 'hide'),
            $tags,
            null
        );
    }

    /**
     * The link to the tab's category, under its name and with the number of products its page lists
     *
     * @param PartInterface $part
     * @param int $categoryId
     * @param WriteContextInterface $context
     * @return WrittenEntryInterface|null Null when the category has no page of its own
     */
    private function all(PartInterface $part, int $categoryId, WriteContextInterface $context): ?WrittenEntryInterface
    {
        $category = $this->session->category($context->getStoreId(), $categoryId);
        if ($category === null) {
            return null;
        }

        return $this->writtenEntries->entry(
            $this->keys->ofCategory($part->getId(), $categoryId, $context),
            $part->getId(),
            $category->getName(),
            $this->categoryLinks->of($category),
            null,
            '',
            false,
            $this->listed->of($context->getStoreId(), $categoryId),
            null,
            '',
            [],
            null
        );
    }
}
