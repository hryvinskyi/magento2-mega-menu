<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenu\Model\Storefront\Factory\FamilyOfThemeFactoryAdapter;
use Hryvinskyi\MegaMenu\Model\Storefront\FamilyOfTheme;
use Hryvinskyi\MegaMenu\Model\Storefront\FamilyOfThemeFactory;
use Hryvinskyi\MegaMenu\Model\Storefront\ThemeFamilies;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeBreakpointsInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\Framework\View\DesignInterface;
use PHPUnit\Framework\TestCase;

/**
 * The family of a store view has the widths of the store view's own theme, whoever asks the family for them; the
 * registered family itself keeps its own
 */
class ThemeFamiliesTest extends TestCase
{
    public function testTheFamilyOfAStoreViewHasTheWidthsOfItsTheme(): void
    {
        $theme = $this->createConfiguredStub(ThemeInterface::class, ['getId' => 7]);
        $registered = $this->createConfiguredStub(ThemeFamilyInterface::class, [
            'getCode' => 'standard',
            'matches' => true,
            'getBreakpoints' => ['m' => 768, 'l' => 1024],
            'getBarFrom' => 'm',
        ]);
        $breakpoints = $this->createMock(ThemeBreakpointsInterface::class);
        $breakpoints->method('of')->with($theme, $registered)->willReturn(['m' => 900, 'l' => 1100]);
        $generated = $this->createStub(FamilyOfThemeFactory::class);
        $generated->method('create')->willReturnCallback(
            static function (array $arguments) use ($breakpoints): FamilyOfTheme {
                ['family' => $family, 'theme' => $ofTheme] = $arguments;
                self::assertInstanceOf(ThemeFamilyInterface::class, $family);
                self::assertInstanceOf(ThemeInterface::class, $ofTheme);

                return new FamilyOfTheme($breakpoints, $family, $ofTheme);
            }
        );
        $families = new ThemeFamilies(
            $this->createConfiguredStub(DesignInterface::class, ['getConfigurationDesignTheme' => '7']),
            $this->createConfiguredStub(ThemeProviderInterface::class, ['getThemeById' => $theme]),
            new FamilyOfThemeFactoryAdapter($generated),
            [$registered]
        );

        $family = $families->ofStore(1);

        self::assertSame(
            ['code' => 'standard', 'widths' => ['m' => 900, 'l' => 1100], 'bar from' => 'm', 'registered' => 768],
            [
                'code' => $family?->getCode(),
                'widths' => $family?->getBreakpoints(),
                'bar from' => $family?->getBarFrom(),
                'registered' => $families->all()[0]->getBreakpoints()['m'],
            ]
        );
    }
}
