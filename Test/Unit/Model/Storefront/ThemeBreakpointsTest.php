<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenu\Model\Storefront\ThemeBreakpoints;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\Config\View;
use Magento\Framework\View\ConfigInterface;
use Magento\Framework\View\Design\ThemeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A breakpoint has the width the theme states for its name; a name the theme does not state, or states with a value
 * that is no width, has the family's
 */
class ThemeBreakpointsTest extends TestCase
{
    private const OF_THE_FAMILY = ['md' => 768, 'lg' => 1024, '2xl' => 1536];

    /**
     * @return array<string, array{mixed, array<string, int>}>
     */
    public static function stated(): array
    {
        return [
            'a theme that states none' => [false, self::OF_THE_FAMILY],
            'some of the names, in pixels or as a bare number' => [
                ['lg' => ' 1100px ', '2xl' => '1600'],
                ['md' => 768, 'lg' => 1100, '2xl' => 1600],
            ],
            'values that are no width in pixels' => [
                ['md' => '48em', 'lg' => ['px' => '1100'], '2xl' => '0px'],
                self::OF_THE_FAMILY,
            ],
            'a name the family does not have' => [['wide' => '1100px'], self::OF_THE_FAMILY],
            'a width that reaches the next breakpoint' => [['md' => '1024px'], self::OF_THE_FAMILY],
            'text where the names belong' => ['1024px', self::OF_THE_FAMILY],
        ];
    }

    /**
     * @param mixed $stated what the theme's view configuration holds
     * @param array<string, int> $expected
     */
    #[DataProvider('stated')]
    public function testEachBreakpointHasTheWidthTheThemeStatesOrElseTheFamilys(mixed $stated, array $expected): void
    {
        $theme = $this->createStub(ThemeInterface::class);
        $view = $this->createMock(View::class);
        $view->method('getVarValue')->with('Hryvinskyi_MegaMenu', 'breakpoints')->willReturn($stated);
        $config = $this->createMock(ConfigInterface::class);
        $config->method('getViewConfig')->with(['area' => 'frontend', 'themeModel' => $theme])->willReturn($view);
        $family = $this->createConfiguredStub(
            ThemeFamilyInterface::class,
            ['getBreakpoints' => self::OF_THE_FAMILY]
        );

        self::assertSame($expected, (new ThemeBreakpoints($config))->of($theme, $family));
    }
}
