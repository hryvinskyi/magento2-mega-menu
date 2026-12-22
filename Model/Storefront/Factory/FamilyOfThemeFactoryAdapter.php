<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront\Factory;

use Hryvinskyi\MegaMenu\Model\Storefront\FamilyOfThemeFactory;
use Hryvinskyi\MegaMenu\Model\Storefront\FamilyOfThemeFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * Delegates to the generated factory of a theme's family
 */
class FamilyOfThemeFactoryAdapter implements FamilyOfThemeFactoryInterface
{
    /**
     * @param FamilyOfThemeFactory $families
     */
    public function __construct(private readonly FamilyOfThemeFactory $families)
    {
    }

    /**
     * @inheritDoc
     */
    public function of(ThemeFamilyInterface $family, ThemeInterface $theme): ThemeFamilyInterface
    {
        return $this->families->create(['family' => $family, 'theme' => $theme]);
    }
}
