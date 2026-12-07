<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

use Magento\Swatches\Helper\Media;
use Magento\Swatches\Model\Swatch;

/**
 * Turns a stored swatch into the swatch the menu may print
 *
 * The menu prints a colour into a style attribute, so a colour is handed on only when it is a hex colour; a picture
 * is handed on as its path in the media folder; a text swatch, an empty one and anything else become no swatch.
 */
class SwatchValue
{
    private const HEX_COLOUR = '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i';

    /**
     * The swatch to hand on
     *
     * @param int $type the stored type: text, colour, picture or empty
     * @param string $stored the stored value
     * @return string A hex colour, a picture's path in the media folder, or '' for none
     */
    public function of(int $type, string $stored): string
    {
        return match ($type) {
            Swatch::SWATCH_TYPE_VISUAL_COLOR => $this->colour($stored),
            Swatch::SWATCH_TYPE_VISUAL_IMAGE => $this->picture($stored),
            default => '',
        };
    }

    /**
     * A stored colour when it is a hex colour
     *
     * @param string $stored
     * @return string
     */
    private function colour(string $stored): string
    {
        return preg_match(self::HEX_COLOUR, $stored) === 1 ? $stored : '';
    }

    /**
     * A stored picture as its path in the media folder
     *
     * @param string $stored the picture's path in the folder of swatch pictures
     * @return string
     */
    private function picture(string $stored): string
    {
        return $stored === '' ? '' : Media::SWATCH_MEDIA_PATH . '/' . ltrim($stored, '/');
    }
}
