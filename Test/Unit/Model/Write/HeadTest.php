<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a page learns of a written menu before it reads the menu
 */
class HeadTest extends TestCase
{
    private function shop(): F
    {
        return (new F())
            ->category(10, F::ROOT, 'Women')->stocked(10)
            ->block(new BlockKindFake('note', ['cond'], [], self::blockTagged(['cms_b_4', 'cat_p_9'])))
            ->block(new BlockKindFake('promo', [], [], self::blockTagged(['cat_p_9'])))
            ->block(new BlockKindFake('gone', ['cond']));
    }

    /**
     * Writes a block of the part's kind that reports these cache tags
     *
     * @param list<string> $tags
     * @return \Closure(PartInterface): WrittenBlockInterface
     */
    private static function blockTagged(array $tags): \Closure
    {
        return static fn (PartInterface $part): WrittenBlockInterface => (new WrittenFactoryFake())
            ->block($part->getId(), $part->getId(), $part->getKind(), 'A block', [], null, null, null, [], [], $tags);
    }

    /**
     * @return array<string, mixed>
     */
    private static function rule(string $fact, string $value): array
    {
        return ['type' => 'mega_menu/combine', 'aggregator' => 'all', 'conditions' => [
            ['type' => $fact, 'operator' => '==', 'value' => $value],
        ]];
    }

    private static function stored(string $fact, string $value): string
    {
        return '{"type":"mega_menu/combine","aggregator":"all","conditions":[{"type":"' . $fact
            . '","attribute":null,"operator":"==","value":"' . $value . '","is_value_processed":null}]}';
    }

    public function testTheHeadHoldsTheDisplayRuleOfEveryItemGroupAndBlockWritten(): void
    {
        $head = $this->shop()->write([
            ['id' => 'i_a', 'k' => 'item', 't' => ['*' => 'A'], 'link' => ['k' => 'none'],
                'cond' => self::rule('customer_group', '4'),
                'sub' => 'mega', 'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [
                    ['id' => 'b_1', 'k' => 'note', 'cond' => self::rule('customer_group', '2')],
                    ['id' => 'b_2', 'k' => 'gone', 'cond' => self::rule('customer_group', '3')],
                ]]]],
            ['id' => 'i_b', 'k' => 'item', 't' => ['*' => 'B'], 'link' => ['k' => 'none']],
            ['id' => 'i_c', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 99],
                'cond' => self::rule('customer_group', '5')],
            ['id' => 'g_1', 'k' => 'cats', 'root' => ['k' => 'root'], 'cond' => self::rule('customer_group', '1')],
        ])->getHead();

        self::assertSame(
            [
                'i_a' => self::stored('customer_group', '4'),
                'b_1' => self::stored('customer_group', '2'),
                'g_1' => self::stored('customer_group', '1'),
            ],
            $head->getRules()
        );
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function facts(): array
    {
        return [
            'a rule about the page being viewed' => ['page_type', true],
            'a rule about something else' => ['customer_group', false],
        ];
    }

    #[DataProvider('facts')]
    public function testAMenuHasPageRulesWhenOneOfItsRulesAsksAboutThePage(string $fact, bool $pageRules): void
    {
        $head = $this->shop()->write([
            ['id' => 'i_a', 'k' => 'item', 't' => ['*' => 'A'], 'link' => ['k' => 'none']],
            ['id' => 'i_b', 'k' => 'item', 't' => ['*' => 'B'], 'link' => ['k' => 'none'],
                'cond' => self::rule($fact, '1')],
        ])->getHead();

        self::assertSame($pageRules, $head->hasPageRules());
    }

    public function testTheHeadNamesTheMenuAndTheKindsAndCacheTagsOfTheBlocksWritten(): void
    {
        $head = $this->shop()->write([
            ['id' => 'i_a', 'k' => 'item', 't' => ['*' => 'A'], 'link' => ['k' => 'none'], 'sub' => 'mega', 'kids' => [
                ['id' => 'c_1', 'k' => 'col', 'w' => 6, 'kids' => [
                    ['id' => 'b_1', 'k' => 'promo'],
                    ['id' => 'b_2', 'k' => 'gone'],
                ]],
                ['id' => 'c_2', 'k' => 'col', 'w' => 6, 'kids' => [['id' => 'b_3', 'k' => 'note']]],
            ]],
        ])->getHead();

        self::assertSame(7, $head->getMenuId());
        self::assertSame(F::STORE, $head->getStoreId());
        self::assertSame('main-menu', $head->getCode());
        self::assertTrue($head->hasSubmenus());
        self::assertSame(['note', 'promo'], $head->getBlockKinds());
        self::assertSame(['cat_p_9', 'cms_b_4'], $head->getCacheTags());
    }
}
