<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Check\Design;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Api\IconCatalogueInterface;
use Hryvinskyi\Icons\Api\IconSetPoolInterface;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\PartIconsInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * The name of one of the menu's own icons, or, with an icon set beside it, of an icon of that set
 *
 * A set is one the shop offers a person to choose from. A set the shop draws from without offering it is refused.
 */
class IconValue implements DesignValueInterface
{
    /**
     * @param PartIconsInterface $icons The menu's own
     * @param IconCatalogueInterface $catalogue The sets a person is offered
     * @param IconSetPoolInterface $sets
     */
    public function __construct(
        private readonly PartIconsInterface $icons,
        private readonly IconCatalogueInterface $catalogue,
        private readonly IconSetPoolInterface $sets
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws UnknownIconSetException When the shop offers a set it does not hold
     * @throws InvalidGlyphDataException When the set's data cannot be read
     */
    public function check(
        FieldDescriptionInterface $field,
        mixed $value,
        string $path,
        array $beside
    ): int|bool|string {
        $set = $beside[DesignFields::ICON_SET] ?? null;
        if (!is_string($value) || ($set === null && !in_array($value, $this->icons->names(), true))) {
            throw new InvalidTreeException(__('The name of one of the menu\'s icons is expected here.'), $path);
        }
        if ($set !== null) {
            $this->checkInSet($value, $set, $path);
        }

        return $value;
    }

    /**
     * Refuse an icon its set cannot give
     *
     * @param string $icon
     * @param mixed $set The code of the set, as it was read
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     * @throws UnknownIconSetException When the shop offers a set it does not hold
     * @throws InvalidGlyphDataException When the set's data cannot be read
     */
    private function checkInSet(string $icon, mixed $set, string $path): void
    {
        $code = is_scalar($set) ? (string)$set : '';
        $name = $this->catalogue->sets()[$code] ?? null;
        if ($name === null) {
            throw new InvalidTreeException(
                __('The icon "%1" cannot be shown: this shop offers no icon set "%2".', $icon, $code),
                $path
            );
        }
        if (!$this->sets->get($code)->hasGlyph($icon)) {
            throw new InvalidTreeException(__('The icon set "%1" has no icon "%2".', $name, $icon), $path);
        }
    }
}
