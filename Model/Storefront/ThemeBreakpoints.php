<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeBreakpointsInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\App\Area;
use Magento\Framework\View\ConfigInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * Reads the widths a theme states for its family's breakpoints from the theme's view configuration
 *
 * The platform's reader follows the theme's parents, so a width a parent states holds for its children until one of
 * them states another. What cannot be a width is passed over: the menu's styles, its script and the admin's screens
 * all read the widths here, and they must agree on a table that works.
 */
class ThemeBreakpoints implements ThemeBreakpointsInterface
{
    private const MODULE = 'Hryvinskyi_MegaMenu';
    private const VARIABLE = 'breakpoints';
    private const WIDTH = '/^([1-9]\d{0,4})(?:px)?$/';

    /**
     * @param ConfigInterface $viewConfig
     */
    public function __construct(private readonly ConfigInterface $viewConfig)
    {
    }

    /**
     * @inheritDoc
     */
    public function of(ThemeInterface $theme, ThemeFamilyInterface $family): array
    {
        $ofTheFamily = $family->getBreakpoints();
        $stated = $this->stated($theme);
        $widths = [];
        foreach ($ofTheFamily as $name => $width) {
            $widths[$name] = $this->width($stated[$name] ?? null) ?? $width;
        }

        return $this->rise($widths) ? $widths : $ofTheFamily;
    }

    /**
     * What the theme's view configuration holds under the breakpoints' names
     *
     * @param ThemeInterface $theme
     * @return array<array-key, mixed>
     */
    private function stated(ThemeInterface $theme): array
    {
        $stated = $this->viewConfig
            ->getViewConfig(['area' => Area::AREA_FRONTEND, 'themeModel' => $theme])
            ->getVarValue(self::MODULE, self::VARIABLE);

        return is_array($stated) ? $stated : [];
    }

    /**
     * A stated width in pixels
     *
     * @param mixed $value such as `1024px` or `1024`
     * @return int|null Null when it is not a whole number of pixels
     */
    private function width(mixed $value): ?int
    {
        return is_string($value) && preg_match(self::WIDTH, trim($value), $found) === 1 ? (int)$found[1] : null;
    }

    /**
     * Whether each width is larger than the one before it
     *
     * @param array<string,int> $widths
     * @return bool
     */
    private function rise(array $widths): bool
    {
        $before = -1;
        foreach ($widths as $width) {
            if ($width <= $before) {
                return false;
            }
            $before = $width;
        }

        return true;
    }
}
