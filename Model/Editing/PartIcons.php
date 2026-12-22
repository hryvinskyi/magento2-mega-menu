<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Editing\PartIconsInterface;

/**
 * The menu's own icons a part may show beside its title, as the container lists them
 *
 * A name is the name of a glyph in the icon set the admin and the storefront draw the menu's own icons from.
 */
class PartIcons implements PartIconsInterface
{
    /**
     * @var list<string>
     */
    private readonly array $names;

    /**
     * @param array<array-key,string> $names in the order a screen offers them
     */
    public function __construct(array $names = [])
    {
        $this->names = array_values($names);
    }

    /**
     * @inheritDoc
     */
    public function names(): array
    {
        return $this->names;
    }
}
