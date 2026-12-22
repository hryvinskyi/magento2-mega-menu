<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * A family of the one theme whose path it is given
 */
class ThemeFamilyFake implements ThemeFamilyInterface
{
    /**
     * @param string $code
     * @param string $themePath the theme's path, such as `Vendor/name`
     */
    public function __construct(
        private readonly string $code,
        private readonly string $themePath
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getLabel(): string
    {
        return $this->code;
    }

    public function matches(ThemeInterface $theme): bool
    {
        return $theme->getThemePath() === $this->themePath;
    }

    public function getBreakpoints(): array
    {
        return ['xs' => 0, 'l' => 1024];
    }

    public function getBarFrom(): string
    {
        return 'l';
    }

    /**
     * @inheritDoc
     */
    public function describeBreakpoints(string $storeViews, string $breakpoints): string
    {
        return sprintf('%s: %s; a bar from %s.', $storeViews, $breakpoints, 'l');
    }

    public function getDefaultAdapter(): string
    {
        return $this->code;
    }

    public function getColours(): array
    {
        return ['ink' => '#333333', 'bar' => '#ffffff', 'panel' => '#ffffff', 'soft' => '#6d6d6d', 'accent' => '#c4281c'];
    }

    /**
     * @inheritDoc
     */
    public function getBarType(): BarTypeInterface
    {
        return new BarTypeFake();
    }
}
