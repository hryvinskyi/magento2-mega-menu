<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Write\PurgedTags;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A written menu that changed cleans the tag of the part that changed and nothing wider; one that came out as it
 * was cleans nothing
 */
class PurgedTagsTest extends TestCase
{
    private const MENU = 7;
    private const STORE = 2;

    /**
     * The menu written now: an item `i_bar` in the bar, whose submenu holds a block `b_inner`
     *
     * @param array<string, string> $rules
     * @param bool $pageRules Whether some rule of the menu asks about the page being viewed
     * @param string $styles The hash of the menu's own styles
     */
    private static function written(
        string $bar,
        string $submenus,
        array $rules = [],
        bool $pageRules = false,
        string $styles = ''
    ): WrittenMenuInterface {
        $factory = new WrittenFactoryFake();

        return $factory->menu(
            self::head($bar, $submenus, $rules, $pageRules, $styles),
            'Main menu',
            (new MenuDesignReader(new MenuFactoryFake()))->defaults(),
            [$factory->entry('i_bar', 'i_bar', 'Bags')]
        );
    }

    /**
     * @param array<string, string> $rules
     * @param bool $pageRules Whether some rule of the menu asks about the page being viewed
     * @param string $styles The hash of the menu's own styles
     */
    private static function head(
        string $bar,
        string $submenus,
        array $rules = [],
        bool $pageRules = false,
        string $styles = ''
    ): WrittenHeadInterface {
        return (new WrittenFactoryFake())->head(
            self::MENU,
            self::STORE,
            'main-menu',
            substr(sha1($bar . $submenus), 0, 12),
            $bar,
            $submenus,
            $rules,
            $pageRules,
            true,
            [],
            [],
            '',
            '',
            $styles
        );
    }

    /**
     * @return array<string, array{WrittenHeadInterface|null, WrittenMenuInterface, list<string>}>
     */
    public static function changes(): array
    {
        $wholesale = '{"aggregator":"all","conditions":[{"type":"customer_group","value":"2"}]}';
        $retail = '{"aggregator":"all","conditions":[{"type":"customer_group","value":"1"}]}';
        $retailOnCategoryPages = '{"aggregator":"all","conditions":[{"type":"customer_group","value":"1"},'
            . '{"type":"page_type","value":"category"}]}';

        return [
            'the first write of a menu for a store view: the bar, the submenus, the stylesheet and every page' => [
                null,
                self::written('bar-1', 'subs-1'),
                ['mgm_7', 'mgm_s_7', 'mgm_st_7', 'mgm_h_2'],
            ],
            'the same bar, the same submenus, the same rules: nothing' => [
                self::head('bar-1', 'subs-1', ['b_inner' => $retail]),
                self::written('bar-1', 'subs-1', ['b_inner' => $retail]),
                [],
            ],
            'the bar changed: the bar only' => [
                self::head('bar-1', 'subs-1'),
                self::written('bar-2', 'subs-1'),
                ['mgm_7'],
            ],
            'a submenu changed: the submenus only' => [
                self::head('bar-1', 'subs-1'),
                self::written('bar-1', 'subs-2'),
                ['mgm_s_7'],
            ],
            'an own style changed: the stylesheet, and the bar, whose link names the stylesheet by its content' => [
                self::head('bar-1', 'subs-1', [], false, 'styles-1'),
                self::written('bar-1', 'subs-1', [], false, 'styles-2'),
                ['mgm_7', 'mgm_st_7'],
            ],
            'both changed: the bar and the submenus' => [
                self::head('bar-1', 'subs-1'),
                self::written('bar-2', 'subs-2'),
                ['mgm_7', 'mgm_s_7'],
            ],
            'a rule given to an item of the bar: the bar, and the submenus it hides with the item' => [
                self::head('bar-1', 'subs-1'),
                self::written('bar-1', 'subs-1', ['i_bar' => $wholesale]),
                ['mgm_7', 'mgm_s_7'],
            ],
            'a rule taken off an item of the bar: the bar and the submenus' => [
                self::head('bar-1', 'subs-1', ['i_bar' => $wholesale]),
                self::written('bar-1', 'subs-1'),
                ['mgm_7', 'mgm_s_7'],
            ],
            'a rule of a block inside a submenu changed: the submenus only' => [
                self::head('bar-1', 'subs-1', ['b_inner' => $retail]),
                self::written('bar-1', 'subs-1', ['b_inner' => $wholesale]),
                ['mgm_s_7'],
            ],
            // A menu that asks nothing about the page prints one address of its submenus for every page of the store
            // view; one that asks prints an address per page. Both are printed into pages, and where the header is
            // cached as a fragment of its own the pages carry the store view's tag alone.
            'the first rule about the page: the bar, the submenus and the pages of the store view' => [
                self::head('bar-1', 'subs-1', ['i_bar' => $retail]),
                self::written('bar-1', 'subs-1', ['i_bar' => $retailOnCategoryPages], true),
                ['mgm_7', 'mgm_s_7', 'mgm_h_2'],
            ],
            'the last rule about the page taken off: the bar, the submenus and the pages of the store view' => [
                self::head('bar-1', 'subs-1', ['i_bar' => $retailOnCategoryPages], true),
                self::written('bar-1', 'subs-1', ['i_bar' => $retail]),
                ['mgm_7', 'mgm_s_7', 'mgm_h_2'],
            ],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('changes')]
    public function testAWriteCleansTheTagsOfWhatChanged(
        ?WrittenHeadInterface $before,
        WrittenMenuInterface $after,
        array $expected
    ): void {
        self::assertSame($expected, (new PurgedTags(new MenuCacheTags()))->afterWrite($before, $after));
    }

    public function testAWrittenMenuRemovedForAStoreViewCleansItsMenuItsStylesheetAndThePagesOfThatStoreView(): void
    {
        self::assertSame(
            ['mgm_7', 'mgm_s_7', 'mgm_st_7', 'mgm_h_2'],
            (new PurgedTags(new MenuCacheTags()))->afterRemoval(self::MENU, self::STORE)
        );
    }

    public function testAMenuGoneAltogetherCleansTheBarTheSubmenusAndTheStylesheetOfThatMenu(): void
    {
        self::assertSame(
            ['mgm_7', 'mgm_s_7', 'mgm_st_7'],
            (new PurgedTags(new MenuCacheTags()))->afterRemoval(self::MENU)
        );
    }
}
