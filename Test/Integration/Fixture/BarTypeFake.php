<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;

/**
 * The bar type of a test's theme family: a bar drawn in the visitor's own fonts, with the menu's default measures
 */
class BarTypeFake implements BarTypeInterface
{
    public function getFontFamily(): string
    {
        return 'Arial, sans-serif';
    }

    public function getFontFile(): string
    {
        return '';
    }

    public function getWeight(): int
    {
        return 600;
    }

    public function getSize(): float
    {
        return 14.0;
    }

    public function getCapsSize(): float
    {
        return 12.5;
    }

    public function getLetterSpacing(): float
    {
        return 0.0;
    }

    public function getCapsLetterSpacing(): float
    {
        return 0.09;
    }

    public function getGap(): float
    {
        return 28.0;
    }

    public function getToggleWidth(): float
    {
        return 24.0;
    }

    public function getOpenMark(): string
    {
        return "\u{25BE}";
    }

    public function getOpenMarkGap(): float
    {
        return 6.0;
    }

    public function getOutsideMark(): string
    {
        return "\u{2197}";
    }

    public function getOutsideMarkGap(): float
    {
        return 4.0;
    }

    public function getBadgeBase(): float
    {
        return 18.0;
    }

    public function getBadgeSize(): float
    {
        return 10.0;
    }

    public function getBadgeWeight(): int
    {
        return 600;
    }

    public function getBadgeLetterSpacing(): float
    {
        return 0.06;
    }

    public function getMaxWidth(): float
    {
        return 1280.0;
    }

    public function getSideRoom(): float
    {
        return 40.0;
    }
}
