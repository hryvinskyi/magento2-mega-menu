<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu's stored Design is read strictly: what it does not hold takes the default, what it should not hold is refused
 */
class MenuDesignReaderTest extends TestCase
{
    public function testAChoiceTheStoredDesignDoesNotHoldTakesItsDefault(): void
    {
        $design = (new MenuDesignReader(new MenuFactoryFake()))->read(['align' => 'left']);

        self::assertSame('left', $design->getAlign());
        self::assertTrue($design->isUppercase());
        self::assertSame('', $design->getBarFrom('a'));
        self::assertSame('hover', $design->getTrigger());
        self::assertSame('fade', $design->getAnimation());
        self::assertSame('drill', $design->getMobile());
        self::assertSame('', $design->getPictures());
        self::assertSame('', $design->getSubmenus());
        self::assertSame('', $design->getAccent());
        self::assertFalse($design->hasBottomBar());
    }

    public function testTheBreakpointOfTheBarIsReadPerBreakpointSet(): void
    {
        $design = (new MenuDesignReader(new MenuFactoryFake()))->read(['from' => ['a' => 'l', 'b' => 'md']]);

        self::assertSame('l', $design->getBarFrom('a'));
        self::assertSame('md', $design->getBarFrom('b'));
        self::assertSame('', $design->getBarFrom('c'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function accents(): array
    {
        return [
            'empty: the theme\'s own accent' => ['', ''],
            'six hex digits in capitals: kept in lower case' => ['#7A4B1F', '#7a4b1f'],
        ];
    }

    #[DataProvider('accents')]
    public function testAnAccentIsKeptInLowerCase(string $stored, string $read): void
    {
        $design = (new MenuDesignReader(new MenuFactoryFake()))->read(['hl' => $stored]);

        self::assertSame($read, $design->getAccent());
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function bottomBars(): array
    {
        return [
            'asked for' => [true],
            'not asked for' => [false],
        ];
    }

    #[DataProvider('bottomBars')]
    public function testTheBottomBarIsAsTheStoredDesignSays(bool $stored): void
    {
        $design = (new MenuDesignReader(new MenuFactoryFake()))->read(['bottom' => $stored]);

        self::assertSame($stored, $design->hasBottomBar());
    }

    public function testADesignReadBackFromTheFormItIsStoredInHoldsEveryChoiceItHad(): void
    {
        $reader = new MenuDesignReader(new MenuFactoryFake());
        $stored = [
            'align' => 'left',
            'caps' => false,
            'from' => ['a' => 'l'],
            'trigger' => 'click',
            'anim' => 'shift',
            'mobile' => 'accordion',
            'images' => 'page',
            'submenus' => 'needed',
            'hl' => '#2f5d50',
            'bottom' => true,
        ];

        self::assertEquals($stored, $reader->read($reader->read($stored)->toArray())->toArray());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedDesigns(): array
    {
        return [
            'a key the Design does not have' => [['align' => 'left', 'shadow' => true], 'shadow'],
            'a choice the Design does not offer' => [['trigger' => 'tap'], 'trigger'],
            'a breakpoint whose name ends in a newline' => [['from' => ['a' => "l\n"]], 'from.a'],
            'an accent one hex digit short' => [['hl' => '#7a4b1'], 'hl'],
            'an accent one hex digit long' => [['hl' => '#7a4b1f0'], 'hl'],
            'an accent that is a number' => [['hl' => 7], 'hl'],
            'a bottom bar that is a text' => [['bottom' => '1'], 'bottom'],
        ];
    }

    /**
     * @param array<string, mixed> $stored
     */
    #[DataProvider('refusedDesigns')]
    public function testAStoredDesignIsRefusedNamingThePlaceOfTheFault(array $stored, string $path): void
    {
        try {
            (new MenuDesignReader(new MenuFactoryFake()))->read($stored);
            self::fail('The Design was read.');
        } catch (InvalidDesignException $refusal) {
            self::assertSame($path, $refusal->getPath());
        }
    }
}
