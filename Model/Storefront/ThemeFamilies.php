<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\App\Area;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\Framework\View\DesignInterface;

/**
 * The theme families the storefront modules register, and which of them a store view's theme belongs to
 *
 * Filled through the container configuration (argument `families`); a module adds a family with an item of its own,
 * and the item's `sortOrder` decides which family is asked first. A store view's family is the first that matches
 * the theme configured for the store view's storefront, and its breakpoints have the widths of that theme.
 *
 * @api
 */
class ThemeFamilies implements ThemeFamiliesInterface
{
    /**
     * @var list<ThemeFamilyInterface>
     */
    private array $families;

    /**
     * @param DesignInterface $design
     * @param ThemeProviderInterface $themes
     * @param FamilyOfThemeFactoryInterface $familyOfTheme
     * @param array<array-key,ThemeFamilyInterface> $families In the order they are asked
     */
    public function __construct(
        private readonly DesignInterface $design,
        private readonly ThemeProviderInterface $themes,
        private readonly FamilyOfThemeFactoryInterface $familyOfTheme,
        array $families = []
    ) {
        $this->families = array_values($families);
    }

    /**
     * @inheritDoc
     */
    public function ofStore(int $storeId): ?ThemeFamilyInterface
    {
        $theme = $this->themeOf($storeId);

        return $theme === null ? null : $this->ofTheme($theme);
    }

    /**
     * @inheritDoc
     */
    public function ofTheme(ThemeInterface $theme): ?ThemeFamilyInterface
    {
        foreach ($this->families as $family) {
            if ($family->matches($theme)) {
                return $this->familyOfTheme->of($family, $theme);
            }
        }

        return null;
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return $this->families;
    }

    /**
     * The theme configured for a store view's storefront
     *
     * The configuration holds a theme's id, or, where nothing is configured, the path the application declares for
     * the storefront (such as `Vendor/name`).
     *
     * @param int $storeId
     * @return ThemeInterface|null Null when no theme is found
     */
    private function themeOf(int $storeId): ?ThemeInterface
    {
        $configured = $this->design->getConfigurationDesignTheme(Area::AREA_FRONTEND, ['store' => $storeId]);
        $theme = is_numeric($configured)
            ? $this->themes->getThemeById((int)$configured)
            : $this->themes->getThemeByFullPath(Area::AREA_FRONTEND . '/' . $configured);

        return $theme->getId() ? $theme : null;
    }
}
