<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * Creates a registered theme family as one theme of it has it
 */
interface FamilyOfThemeFactoryInterface
{
    /**
     * Create the family of a theme
     *
     * @param ThemeFamilyInterface $family The registered family the theme belongs to
     * @param ThemeInterface $theme
     * @return ThemeFamilyInterface
     */
    public function of(ThemeFamilyInterface $family, ThemeInterface $theme): ThemeFamilyInterface;
}
