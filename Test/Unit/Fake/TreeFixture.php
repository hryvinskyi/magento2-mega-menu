<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\ExpressionTree\Model\ExpressionParser;
use Hryvinskyi\ExpressionTree\Model\OperatorPool;
use Hryvinskyi\ExpressionTree\Model\Operator\AtLeastOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\AtMostOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\EqualsOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\LessThanOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\MoreThanOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\NoneOfOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\NotEqualsOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\OneOfOperator;
use Hryvinskyi\ExpressionTree\Model\Operator\ValueOrder;
use Hryvinskyi\ExpressionTree\Model\StoredFormWriter;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenu\Model\Rule\RuleChecker;
use Hryvinskyi\MegaMenu\Model\Rule\RuleVocabulary;
use Hryvinskyi\MegaMenu\Model\Tree\Change\ChangeOperations;
use Hryvinskyi\MegaMenu\Model\Tree\Change\MoveOperation;
use Hryvinskyi\MegaMenu\Model\Tree\Change\SetOperation;
use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\FieldGroups;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Tree\PartFields;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\BlockParts;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\CategoryGroupPart;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\ColumnPart;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\DropdownSubmenu;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\ItemPart;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\LinkPart;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\NoSubmenu;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PanelSubmenu;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\SubmenuStructures;
use Hryvinskyi\MegaMenu\Model\Tree\TreeChanges;
use Hryvinskyi\MegaMenu\Model\Tree\TreeDiff;
use Hryvinskyi\MegaMenu\Model\Tree\TreeEditor;
use Hryvinskyi\MegaMenu\Model\Tree\TreeParser;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Model\Visit\Fact\CategoryPageFact;
use Hryvinskyi\MegaMenu\Model\Visit\Fact\CmsPageFact;
use Hryvinskyi\MegaMenu\Model\Visit\Fact\CustomerGroupFact;
use Hryvinskyi\MegaMenu\Model\Visit\Fact\DateFact;
use Hryvinskyi\MegaMenu\Model\Visit\Fact\PageTypeFact;
use Hryvinskyi\MegaMenu\Model\Visit\VisitFacts;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupFields;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\Adapter\IcuNameCollation;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CatalogueOrder;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CategoryOrders;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\CountOrder;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\NameOrder;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;

/**
 * The tree's services built as the container builds them, over test doubles of the kinds other modules register
 *
 * Reference kinds: the shop's own six, over the shop that `ReferenceKindsFixture` holds in memory. One block
 * kind, `links`, which takes a heading `t` and holds `link` parts, beside the kinds a test adds. The category
 * group, `cats`, which stands among the items. The five visit facts and the eight operators the shop registers.
 */
class TreeFixture
{
    /**
     * The tree parser, with the kinds of block a test adds beside `links`
     *
     * @param list<BlockKindInterface> $blocks
     * @return TreeParser
     */
    public static function parser(array $blocks = []): TreeParser
    {
        $factory = new TreeFactoryFake();
        $reader = new ValuesReader($factory);
        $fields = self::fieldChecker();
        $partFields = new PartFields($reader, self::ruleChecker());
        $kinds = self::kinds($fields, $blocks);

        return new TreeParser(
            $kinds,
            $partFields,
            $reader,
            self::operations($kinds, $fields, $partFields),
            $factory,
            $factory
        );
    }

    /**
     * The tree parser over a pool of kinds a test built
     *
     * @param PartKinds $kinds
     * @return TreeParser
     */
    public static function parserOver(PartKinds $kinds): TreeParser
    {
        $factory = new TreeFactoryFake();
        $reader = new ValuesReader($factory);
        $fields = self::fieldChecker();
        $partFields = new PartFields($reader, self::ruleChecker());

        return new TreeParser(
            $kinds,
            $partFields,
            $reader,
            self::operations($kinds, $fields, $partFields),
            $factory,
            $factory
        );
    }

    public static function changes(): TreeChanges
    {
        $fields = self::fieldChecker();
        $partFields = new PartFields(new ValuesReader(new TreeFactoryFake()), self::ruleChecker());

        return new TreeChanges(self::operations(self::kinds($fields), $fields, $partFields));
    }

    public static function diff(): TreeDiff
    {
        return new TreeDiff(new TreeFactoryFake());
    }

    /**
     * The stored text of a document
     *
     * @param array<array-key,mixed> $document
     * @return string
     */
    public static function json(array $document): string
    {
        return json_encode($document, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * The stored text of a menu whose top level holds these parts
     *
     * @param list<array<array-key,mixed>> $kids
     * @return string
     */
    public static function menu(array $kids): string
    {
        return self::json(['v' => 1, 'kids' => $kids]);
    }

    /**
     * An item that links nowhere, with fields of its own
     *
     * @param string $id
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    public static function item(string $id, array $fields = []): array
    {
        return ['id' => $id, 'k' => 'item', 'link' => ['k' => 'none']] + $fields;
    }

    public static function fieldChecker(): FieldChecker
    {
        $kinds = ReferenceKindsFixture::kinds();

        return new FieldChecker(
            $kinds,
            $kinds,
            self::ruleChecker()
        );
    }

    /**
     * The expression block's parser, with every operator the block ships
     *
     * @return ExpressionParser
     */
    public static function expressions(): ExpressionParser
    {
        return new ExpressionParser(new ExpressionNodeFactoryFake(), self::operators(), new StoredFormWriter());
    }

    /**
     * The operators the expression block ships, as the container registers them
     *
     * @return OperatorPool
     */
    public static function operators(): OperatorPool
    {
        $order = new ValueOrder();

        return new OperatorPool([
            new EqualsOperator(),
            new NotEqualsOperator(),
            new OneOfOperator(),
            new NoneOfOperator(),
            new AtLeastOperator($order),
            new MoreThanOperator($order),
            new AtMostOperator($order),
            new LessThanOperator($order),
        ]);
    }

    /**
     * What a display rule may ask about a visit: the five facts the shop registers
     *
     * @return VisitFacts
     */
    public static function visitFacts(): VisitFacts
    {
        return new VisitFacts([
            new CustomerGroupFact(),
            new DateFact(),
            new PageTypeFact(),
            new CategoryPageFact(),
            new CmsPageFact(),
        ]);
    }

    /**
     * The three orders of a category group, as the container registers them
     *
     * @param WriteSession $session
     * @param StockDisplayFake $stock
     * @return CategoryOrders
     */
    public static function orders(WriteSession $session, StockDisplayFake $stock): CategoryOrders
    {
        return new CategoryOrders([
            new CatalogueOrder(),
            new NameOrder(new StoreViewsFake(), new IcuNameCollation(new CollatorFactoryFake())),
            new CountOrder(new ListedNumber($session, $stock)),
        ]);
    }

    /**
     * The kinds of block the parser knows: `links`, and those a test adds
     *
     * @param list<BlockKindInterface> $blocks
     * @return BlockKinds
     */
    public static function blockKinds(array $blocks = []): BlockKinds
    {
        return new BlockKinds([new BlockKindFake('links', ['t'], ['link']), ...$blocks]);
    }

    private static function ruleChecker(): RuleChecker
    {
        return new RuleChecker(self::expressions(), new RuleVocabulary(self::visitFacts()));
    }

    /**
     * The shapes of submenu an item may open, as the container registers them
     *
     * @return SubmenuStructures
     */
    public static function submenuStructures(): SubmenuStructures
    {
        $descriptions = new DescriptionFactoryFake();

        return new SubmenuStructures([
            new NoSubmenu($descriptions),
            new DropdownSubmenu($descriptions),
            new PanelSubmenu($descriptions, 'mega', 'A panel of columns'),
            new PanelSubmenu($descriptions, 'tabs', 'A tab per subcategory', ['src']),
        ]);
    }

    /**
     * The fields of a category group, over a shop with no categories of its own
     *
     * @return CategoryGroupFields
     */
    public static function categoryGroupFields(): CategoryGroupFields
    {
        $descriptions = new DescriptionFactoryFake();

        return new CategoryGroupFields(
            self::fieldChecker(),
            self::orders(
                new WriteSession(new CategoryReaderFake(), new CategoryAvailabilityFake()),
                new StockDisplayFake()
            ),
            $descriptions,
            new CommonFields($descriptions, new FieldGroups())
        );
    }

    /**
     * The four kinds that give a menu its shape, over a pool of kinds of block
     *
     * @param BlockKinds $blocks
     * @return PartKinds
     */
    public static function partKindsOver(BlockKinds $blocks): PartKinds
    {
        $fields = self::fieldChecker();
        $descriptions = new DescriptionFactoryFake();
        $groups = new FieldGroups();
        $common = new CommonFields($descriptions, $groups);

        return new PartKinds(
            new BlockParts($blocks),
            [
                new ItemPart($fields, self::submenuStructures(), $descriptions, $descriptions, $common, $groups),
                new ColumnPart($fields, $descriptions, $descriptions, $common),
                new LinkPart($fields, $descriptions, $descriptions, $groups),
                new CategoryGroupPart(self::categoryGroupFields(), $descriptions),
            ]
        );
    }

    /**
     * @param FieldChecker $fields
     * @param list<BlockKindInterface> $blocks
     * @return PartKinds
     */
    private static function kinds(FieldChecker $fields, array $blocks = []): PartKinds
    {
        return self::partKindsOver(self::blockKinds($blocks));
    }

    private static function operations(PartKinds $kinds, FieldChecker $fields, PartFields $partFields): ChangeOperations
    {
        $factory = new TreeFactoryFake();
        $editor = new TreeEditor($factory);

        return new ChangeOperations([
            new MoveOperation($fields, $editor),
            new SetOperation($kinds, $partFields, $factory, $editor),
        ]);
    }
}
