<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Block\BannerBlock;
use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenu\Model\Block\CategoryGroupBlock;
use Hryvinskyi\MegaMenu\Model\Block\CmsBlock;
use Hryvinskyi\MegaMenu\Model\Block\FilterBlock;
use Hryvinskyi\MegaMenu\Model\Block\LinksBlock;
use Hryvinskyi\MegaMenu\Model\Block\ProductsBlock;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageFact;
use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\LinkedThings;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\TreeParser;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Model\Picture\PicturePath;
use Hryvinskyi\MegaMenu\Model\Editing\FieldGroups;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Model\Rule\RuleVocabulary;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\CategoryGroupAmongLinks;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\ItemEntries;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\ItemWithoutSubmenu;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\PartsAmongLinks;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\TopLevelOnly;
use Hryvinskyi\MegaMenu\Model\Write\BarCategories;
use Hryvinskyi\MegaMenu\Model\Write\BarWriter;
use Hryvinskyi\MegaMenu\Model\Version\StoredPlacement;
use Hryvinskyi\MegaMenu\Model\Version\Version;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryGroupLinks;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryGroupView;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\GroupInDraft;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\GroupReferences;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\LeftOutCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\PrintedCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\ShownSubcategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupFields;
use Hryvinskyi\MegaMenu\Model\Write\CategoryLink;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupEntries;
use Hryvinskyi\MegaMenu\Model\Write\CategoryPicture;
use Hryvinskyi\MegaMenu\Model\Write\ColumnWriter;
use Hryvinskyi\MegaMenu\Model\Write\Head\HeadWriter;
use Hryvinskyi\MegaMenu\Model\Write\Head\MenuHashes;
use Hryvinskyi\MegaMenu\Model\Write\Head\PartRules;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\LinkedEntryWriter;
use Hryvinskyi\MegaMenu\Model\Write\MenuBuilder;
use Hryvinskyi\MegaMenu\Model\Write\OwnDesignWriter;
use Hryvinskyi\MegaMenu\Model\Write\ReferencedCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\EmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\LinkToEmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\Screens;
use Hryvinskyi\MegaMenu\Model\Write\Submenu\DropdownWriter;
use Hryvinskyi\MegaMenu\Model\Write\Submenu\NoSubmenuWriter;
use Hryvinskyi\MegaMenu\Model\Write\Submenu\PanelWriter;
use Hryvinskyi\MegaMenu\Model\Write\Submenu\SubmenuWriters;
use Hryvinskyi\MegaMenu\Model\Write\Submenu\TabsWriter;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenu\Model\Written\Document\DocumentReader;
use Hryvinskyi\MegaMenu\Model\Written\Document\DocumentWriter;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenParts;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\CategoryGroupConversionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\CategoryGroupViewInterface;
use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;

/**
 * The menu builder as the container builds it, over a shop a test fills: categories below the root 2, their
 * availability, CMS pages and blocks, the settings, how the shop shows out-of-stock products, the pictures that can
 * be made, and kinds of block
 *
 * Every store view has the code `de` and links starting from `https://shop.test/de/`. A category is served at
 * `category-<id>.html`. A category whose figures a test does not set has nothing to buy; the settings start at the
 * values the module ships with. The module's own kinds of block — `cats`, `links`, `banner`, `cms`, `filter` and
 * `products` — are registered; a kind a test adds with the same code takes the place of the module's. The values of
 * attributes come from `->attributeValues`; the product sources are the ones a test adds with `->source()`.
 */
class WriteFixture
{
    public const ROOT = 2;
    public const STORE = 1;
    public const MENU = 7;

    /**
     * @var MegaMenuConfigFake
     */
    public MegaMenuConfigFake $config;

    /**
     * @var StockDisplayFake
     */
    public StockDisplayFake $stock;

    /**
     * @var CategoryAvailabilityFake
     */
    public CategoryAvailabilityFake $availability;

    /**
     * @var list<CategoryFact>
     */
    private array $categories = [];

    /**
     * @var list<PageFact>
     */
    private array $pages = [];

    /**
     * @var PictureWriterFake
     */
    public PictureWriterFake $pictures;

    /**
     * @var CmsBlockReaderFake
     */
    public CmsBlockReaderFake $cmsBlocks;

    /**
     * @var AttributeValuesReaderFake
     */
    public AttributeValuesReaderFake $attributeValues;

    /**
     * @var list<BlockKindInterface>
     */
    private array $blocks = [];

    /**
     * @var list<ProductSourceInterface>
     */
    private array $sources = [];

    /**
     * @var list<BlockKindInterface> the module's own kinds, as the last builder built them
     */
    private array $ownBlocks = [];

    public function __construct()
    {
        $this->config = new MegaMenuConfigFake();
        $this->stock = new StockDisplayFake();
        $this->availability = new CategoryAvailabilityFake();
        $this->pictures = new PictureWriterFake();
        $this->cmsBlocks = new CmsBlockReaderFake();
        $this->attributeValues = new AttributeValuesReaderFake();
    }

    /**
     * The address a category is served at
     *
     * @param int $id
     * @return string
     */
    public static function url(int $id): string
    {
        return ReferenceKindsFixture::BASE . 'category-' . $id . '.html';
    }

    public function category(
        int $id,
        int $parentId,
        string $name,
        bool $active = true,
        bool $inMenu = true,
        string $image = '',
        ?string $url = null
    ): self {
        $this->categories[] = new CategoryFact(
            $id,
            $parentId,
            $name,
            $url ?? self::url($id),
            $active,
            $inMenu,
            $image
        );

        return $this;
    }

    /**
     * Set a category's figures: how many products its page lists, how many of those are in stock, and whether
     * anything in it or below it can be bought
     */
    public function figures(int $id, int $listed, int $inStock, bool $branchHasStock): self
    {
        $this->availability->set($id, $listed, $inStock, $branchHasStock);

        return $this;
    }

    /**
     * Give a category one listed product, in stock
     */
    public function stocked(int $id): self
    {
        return $this->figures($id, 1, 1, true);
    }

    public function page(string $identifier, string $title, bool $active = true): self
    {
        $this->pages[] = new PageFact($identifier, $title, ReferenceKindsFixture::BASE . $identifier, $active);

        return $this;
    }

    public function block(BlockKindInterface $kind): self
    {
        $this->blocks[] = $kind;

        return $this;
    }

    public function source(ProductSourceInterface $source): self
    {
        $this->sources[] = $source;

        return $this;
    }

    /**
     * Write a menu whose top level holds these parts, for store view 1
     *
     * @param list<array<array-key,mixed>> $kids
     * @return WrittenMenuInterface
     */
    public function write(array $kids): WrittenMenuInterface
    {
        return $this->writeWith($kids, self::design([]));
    }

    /**
     * Write a menu shown in a Design
     *
     * @param list<array<array-key,mixed>> $kids
     * @param MenuDesignInterface $design
     * @return WrittenMenuInterface
     */
    public function writeWith(array $kids, MenuDesignInterface $design): WrittenMenuInterface
    {
        return $this->built($kids, $design, false);
    }

    /**
     * Write a menu as the person editing it is shown it
     *
     * @param list<array<array-key,mixed>> $kids
     * @return WrittenMenuInterface
     */
    public function writeEdited(array $kids): WrittenMenuInterface
    {
        return $this->built($kids, self::design([]), true);
    }

    /**
     * @param list<array<array-key,mixed>> $kids
     * @param MenuDesignInterface $design
     * @param bool $emptyParts
     * @return WrittenMenuInterface
     */
    private function built(array $kids, MenuDesignInterface $design, bool $emptyParts): WrittenMenuInterface
    {
        $builder = $this->builder();
        $tree = TreeFixture::parser([...$this->ownBlocks, ...$this->blocks])->parse(TreeFixture::menu($kids));

        return $builder->build(self::menu(), $tree, $design, self::STORE, $emptyParts);
    }

    /**
     * The writer of a bar alone, as the last builder() built it
     *
     * @var BarWriter|null
     */
    private ?BarWriter $barWriter = null;

    /**
     * The writer of a bar alone — the top level, with nothing of what opens under its items — over this shop
     *
     * @return BarWriter
     */
    public function barWriter(): BarWriter
    {
        $this->builder();

        return $this->barWriter ?? throw new \LogicException('The shop built no bar writer.');
    }

    /**
     * The kinds of block this shop has: the module's own six, and those a test added
     *
     * @return BlockKinds
     */
    public function blockKinds(): BlockKinds
    {
        $this->builder();

        return new BlockKinds([...$this->ownBlocks, ...$this->blocks]);
    }

    /**
     * What the editor's screen of a category group reads, over a menu whose draft holds these parts
     *
     * The draft is the stored tree of menu 7, read through the parser over this shop's kinds, so a group is found
     * where the parts put it and the place it stands in is the one the kinds give it.
     *
     * @param list<array<array-key,mixed>> $kids
     * @return array{view: CategoryGroupViewInterface, links: CategoryGroupConversionInterface}
     */
    public function groupEditing(array $kids): array
    {
        $kinds = TreeFixture::partKindsOver($this->blockKinds());
        $parser = TreeFixture::parserOver($kinds);
        $categories = new CategoryReaderFake($this->categories, [], [], self::ROOT);
        $references = ReferenceKindsFixture::kinds($categories, new PageReaderFake($this->pages));
        $session = new WriteSession($categories, $this->availability);
        $drafts = self::draftOf($parser, $kids);
        $found = new GroupInDraft(
            $drafts,
            new StoreViewsFake(),
            new WriteContextFactoryFake(),
            new BarCategories($references),
            $session,
            $kinds
        );
        $groupReferences = new GroupReferences($references);
        $factory = new GroupEditingFactoryFake();
        $shown = new ShownSubcategories(
            $session,
            $groupReferences,
            new LeftOutCategories($this->config, new EmptyCategory($session), $session),
            new PrintedCategories(TreeFixture::orders($session, $this->stock)),
            new ShownTitle(),
            $factory
        );

        return [
            'view' => new CategoryGroupView($found, $shown),
            'links' => new CategoryGroupLinks($found, $shown, $groupReferences, $factory),
        ];
    }

    /**
     * The store of drafts, holding the draft of menu 7 with these parts, read through the parser
     *
     * @param TreeParser $parser
     * @param list<array<array-key,mixed>> $kids
     * @return VersionStoreFake
     */
    private static function draftOf(TreeParser $parser, array $kids): VersionStoreFake
    {
        return new VersionStoreFake([
            (new Version(
                $parser,
                new MenuDesignReader(new MenuFactoryFake()),
                new StoredPlacement(new MenuStoreFake(), new PlacementFactoryFake(), new StoreViewsFake())
            ))->withData(
                1,
                self::MENU,
                VersionInterface::KIND_DRAFT,
                null,
                '',
                TreeFixture::menu($kids),
                null,
                null,
                null,
                null,
                '2026-12-01 10:00:00',
                'admin',
                '',
                1,
                null
            ),
        ]);
    }

    /**
     * What the editor's screen reads of the things a menu links to, over a menu whose draft holds these parts
     *
     * @param list<array<array-key,mixed>> $kids
     * @return LinkedThings
     */
    public function linkedThings(array $kids): LinkedThings
    {
        $parser = TreeFixture::parserOver(TreeFixture::partKindsOver($this->blockKinds()));
        $categories = new CategoryReaderFake($this->categories, [], [], self::ROOT);
        $references = ReferenceKindsFixture::kinds($categories, new PageReaderFake($this->pages));
        $session = new WriteSession($categories, $this->availability);

        return new LinkedThings(
            self::draftOf($parser, $kids),
            new StoreViewsFake(),
            new WriteContextFactoryFake(),
            $session,
            new ReferenceWalk($references, $references, new ValuesReader(new TreeFactoryFake())),
            new ValuesReader(new TreeFactoryFake()),
            $references,
            new ListedNumber($session, $this->stock),
            new LinkedThingFactoryFake()
        );
    }

    public function builder(): MenuBuilder
    {
        $categories = new CategoryReaderFake($this->categories, [], [], self::ROOT);
        $links = ReferenceKindsFixture::kinds($categories, new PageReaderFake($this->pages));
        $written = new WrittenFactoryFake();
        $contexts = new WriteContextFactoryFake();
        $session = new WriteSession($categories, $this->availability);
        $empty = new EmptyCategory($session);
        $listed = new ListedNumber($session, $this->stock);
        $titles = new ShownTitle();
        $keys = new Keys();
        $screens = new Screens();
        $categoryLinks = new CategoryLink($written);
        $groups = new CategoryGroupEntries(
            $session,
            new GroupReferences($links),
            new LeftOutCategories($this->config, $empty, $session),
            new PrintedCategories(TreeFixture::orders($session, $this->stock)),
            $listed,
            $titles,
            $categoryLinks,
            $keys,
            $written,
            $written,
            new CategoryPicture($this->pictures),
            $screens
        );
        $ownDesigns = new OwnDesignWriter($this->pictures, $written);
        $linkedEntries = new LinkedEntryWriter(
            $links,
            $this->config,
            new LinkToEmptyCategory($this->config, $empty),
            $titles,
            $screens,
            $keys,
            $written,
            $ownDesigns
        );
        $fields = TreeFixture::fieldChecker();
        $descriptions = new DescriptionFactoryFake();
        $common = new CommonFields($descriptions, new FieldGroups());
        $design = TreeFixture::designFields();
        $this->ownBlocks = [
            new CategoryGroupBlock(
                TreeFixture::categoryGroupFields(),
                $groups,
                $session,
                $titles,
                $categoryLinks,
                $screens,
                $keys,
                $written,
                $written,
                $descriptions
            ),
            new LinksBlock(
                $fields,
                $linkedEntries,
                $titles,
                $screens,
                $keys,
                $written,
                $descriptions,
                $descriptions,
                $common,
                $design
            ),
            new BannerBlock(
                $fields,
                $links,
                $this->config,
                $this->pictures,
                $titles,
                $screens,
                $keys,
                $written,
                $descriptions,
                $descriptions,
                $common,
                $design,
                new PicturePath()
            ),
            new CmsBlock(
                $fields,
                $this->cmsBlocks,
                $titles,
                $screens,
                $keys,
                $written,
                $descriptions,
                $descriptions,
                $common,
                $design
            ),
            new FilterBlock(
                $fields,
                new ReferencedCategory($links),
                $session,
                $this->attributeValues,
                $this->stock,
                $titles,
                $screens,
                $keys,
                $written,
                $written,
                $written,
                $descriptions,
                $descriptions,
                $common,
                $design
            ),
            new ProductsBlock(
                $fields,
                new ProductSources($this->sources),
                new ReferencedCategory($links),
                $session,
                $listed,
                $titles,
                $categoryLinks,
                $screens,
                $keys,
                $written,
                $written,
                $descriptions,
                $descriptions,
                $common,
                $design
            ),
        ];
        $columns = new ColumnWriter(
            new BlockKinds([...$this->ownBlocks, ...$this->blocks]),
            $screens,
            $keys,
            $written,
            $written,
            $ownDesigns,
            $titles
        );
        $submenus = new SubmenuWriters([
            new NoSubmenuWriter(),
            new DropdownWriter($written),
            new PanelWriter($columns, $written),
            new TabsWriter(
                $links,
                $session,
                $empty,
                $listed,
                $columns,
                $contexts,
                $keys,
                $categoryLinks,
                $written,
                $written
            ),
        ]);
        $among = new PartsAmongLinks([
            new ItemEntries($linkedEntries, $submenus),
            new CategoryGroupAmongLinks($groups, $ownDesigns),
        ]);
        $facts = TreeFixture::visitFacts();
        $head = new HeadWriter(
            new PartRules(TreeFixture::expressions(), new RuleVocabulary($facts), $facts),
            new WrittenParts(),
            new MenuHashes(new DocumentWriter(), new WrittenParts()),
            $written
        );

        $this->barWriter = new BarWriter(
            new StoreViewsFake(),
            $contexts,
            new BarCategories($links),
            $session,
            new TopLevelOnly($among, [new ItemWithoutSubmenu($linkedEntries)])
        );

        return new MenuBuilder(
            new StoreViewsFake(),
            $contexts,
            new BarCategories($links),
            $session,
            $among,
            $head,
            $written
        );
    }

    /**
     * The menu that is written: `main-menu`, named as the caller says
     *
     * @param string $name
     * @return MenuInterface
     */
    public static function menu(string $name = 'Main menu'): MenuInterface
    {
        return (new MenuFactoryFake())->menu(
            self::MENU,
            'main-menu',
            $name,
            MenuInterface::PLACE_HEADER,
            [self::STORE],
            '2026-12-01 10:00:00',
            'console'
        );
    }

    /**
     * A Design that differs from the defaults in the choices given
     *
     * @param array<string, mixed> $choices
     * @return MenuDesignInterface
     * @throws InvalidDesignException When a choice is not one the Design offers
     */
    public static function design(array $choices): MenuDesignInterface
    {
        return (new MenuDesignReader(new MenuFactoryFake()))->read($choices);
    }

    public static function codec(): WrittenMenuCodec
    {
        $written = new WrittenFactoryFake();

        return new WrittenMenuCodec(
            new DocumentWriter(),
            new DocumentReader(
                $written,
                $written,
                $written,
                $written,
                $written,
                $written,
                $written,
                new MenuDesignReader(new MenuFactoryFake()),
                $written
            )
        );
    }

    /**
     * The titles of entries, in order
     *
     * @param list<WrittenEntryInterface> $entries
     * @return list<string>
     */
    public static function titles(array $entries): array
    {
        return array_map(static fn (WrittenEntryInterface $entry): string => $entry->getTitle(), $entries);
    }
}
