<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ContrastInterface;

/**
 * Each colour's relative luminance is the weighted sum of its linearised sRGB channels; the ratio of two is the
 * lighter one's plus 0.05 over the darker one's plus 0.05
 */
class Contrast implements ContrastInterface
{
    private const HEX = '/^#[0-9a-f]{6}$/i';

    /**
     * @inheritDoc
     */
    public function ratio(string $one, string $other): float
    {
        $lighter = $this->luminance($one);
        $darker = $this->luminance($other);
        if ($darker > $lighter) {
            [$lighter, $darker] = [$darker, $lighter];
        }

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @inheritDoc
     */
    public function best(string $background, string $first, string $second): string
    {
        return $this->ratio($background, $second) > $this->ratio($background, $first) ? $second : $first;
    }

    /**
     * The relative luminance of a colour
     *
     * @param string $colour
     * @return float From 0 (black) to 1 (white)
     * @throws \InvalidArgumentException When the colour is not `#rrggbb`
     */
    private function luminance(string $colour): float
    {
        if (preg_match(self::HEX, $colour) !== 1) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a colour of the form #rrggbb.', $colour));
        }
        $channels = array_map(
            static function (string $hex): float {
                $value = hexdec($hex) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            },
            str_split(substr($colour, 1), 2)
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
