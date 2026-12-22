<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\Icons\Api\GlyphNamesProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\PartIconsInterface;

/**
 * The icons a part may show, as glyphs an admin page prints, so a screen that offers them draws each one, an icon
 * another module adds to the list included
 */
class PartIconGlyphNames implements GlyphNamesProviderInterface
{
    /**
     * @param PartIconsInterface $partIcons
     * @param string $set The code of the icon set an admin screen draws them from
     */
    public function __construct(
        private readonly PartIconsInterface $partIcons,
        private readonly string $set = 'material-symbols-outlined'
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getNames(): array
    {
        return [$this->set => $this->partIcons->names()];
    }
}
