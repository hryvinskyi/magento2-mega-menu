<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeBreakpointsInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * A registered theme family as one theme of it has it: the breakpoints have the theme's widths, and the rest is the
 * family's
 *
 * The widths are read when they are first asked for, so a page whose menu is printed from the cache reads no theme's
 * configuration.
 */
class FamilyOfTheme implements ThemeFamilyInterface
{
    /**
     * @var array<string, int>|null
     */
    private ?array $widths = null;

    /**
     * @param ThemeBreakpointsInterface $breakpoints
     * @param ThemeFamilyInterface $family
     * @param ThemeInterface $theme
     */
    public function __construct(
        private readonly ThemeBreakpointsInterface $breakpoints,
        private readonly ThemeFamilyInterface $family,
        private readonly ThemeInterface $theme
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->family->getCode();
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->family->getLabel();
    }

    /**
     * @inheritDoc
     */
    public function matches(ThemeInterface $theme): bool
    {
        return $this->family->matches($theme);
    }

    /**
     * @inheritDoc
     */
    public function getBreakpoints(): array
    {
        return $this->widths ??= $this->breakpoints->of($this->theme, $this->family);
    }

    /**
     * @inheritDoc
     */
    public function getBarFrom(): string
    {
        return $this->family->getBarFrom();
    }

    /**
     * @inheritDoc
     */
    public function describeBreakpoints(string $storeViews, string $breakpoints): string
    {
        return $this->family->describeBreakpoints($storeViews, $breakpoints);
    }

    /**
     * @inheritDoc
     */
    public function getDefaultAdapter(): string
    {
        return $this->family->getDefaultAdapter();
    }

    /**
     * @inheritDoc
     */
    public function getColours(): array
    {
        return $this->family->getColours();
    }

    /**
     * @inheritDoc
     */
    public function getBarType(): BarTypeInterface
    {
        return $this->family->getBarType();
    }
}
