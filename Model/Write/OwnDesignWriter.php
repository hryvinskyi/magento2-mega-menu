<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Picture\PictureWriterInterface;
use Hryvinskyi\MegaMenu\Model\Tree\PartDesigns;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\DesignFactoryInterface;

/**
 * Writes a part's own design as the storefront reads it
 *
 * Its values are kept as the tree holds them, apart from what it shows beside its title: an icon is written by its
 * name, with the code of its set when it was chosen from one; a picture is made at the size it is shown at — 22
 * pixels square before the title, 44 above it — with no alternative text, since a screen reader reads the title. A
 * picture that cannot be made leaves the part without it; the part is written all the same.
 */
class OwnDesignWriter
{
    private const ICON = 'ic';
    private const KIND = 'k';
    private const VALUE = 'v';
    private const PLACE = 'pos';
    private const SHOWS_ICON = 'icon';
    private const SHOWS_PICTURE = 'img';
    private const SIZE_BEFORE = 22;
    private const SIZE_ABOVE = 44;

    /**
     * @param PictureWriterInterface $pictures
     * @param DesignFactoryInterface $designs
     */
    public function __construct(
        private readonly PictureWriterInterface $pictures,
        private readonly DesignFactoryInterface $designs
    ) {
    }

    /**
     * Get the written design of a part
     *
     * @param PartInterface $part
     * @param WriteContextInterface $context
     * @return WrittenDesignInterface|null Null for a part with no design of its own
     */
    public function of(PartInterface $part, WriteContextInterface $context): ?WrittenDesignInterface
    {
        $values = $part->getValues();
        if (!$values->has(PartDesigns::FIELD)) {
            return null;
        }
        $design = $values->child(PartDesigns::FIELD);
        $beside = $design->child(self::ICON);
        $place = $beside->text(self::PLACE) === WrittenDesignInterface::ICON_ABOVE
            ? WrittenDesignInterface::ICON_ABOVE
            : WrittenDesignInterface::ICON_BEFORE;
        $shows = $beside->text(self::KIND);
        $icon = $shows === self::SHOWS_ICON ? $beside->text(self::VALUE) : '';
        $size = $place === WrittenDesignInterface::ICON_ABOVE ? self::SIZE_ABOVE : self::SIZE_BEFORE;

        return $this->designs->design(
            $this->kept(array_diff_key($design->toArray(), [self::ICON => true])),
            $icon,
            $shows === self::SHOWS_PICTURE
                ? $this->pictures->make($context->getStoreId(), $beside->text(self::VALUE), $size, $size, '')
                : null,
            $place,
            $icon === '' ? '' : $beside->text(DesignFields::ICON_SET)
        );
    }

    /**
     * The values of a design, each a number, a flag, a text or one level of those
     *
     * @param array<array-key,mixed> $values
     * @return array<string, int|bool|string|array<string, int|bool|string>>
     */
    private function kept(array $values): array
    {
        $kept = [];
        foreach ($values as $key => $value) {
            if (is_int($value) || is_bool($value) || is_string($value)) {
                $kept[(string)$key] = $value;
                continue;
            }
            if (is_array($value)) {
                $kept[(string)$key] = $this->scalars($value);
            }
        }

        return $kept;
    }

    /**
     * The members of a record that are a number, a flag or a text
     *
     * @param array<array-key,mixed> $record
     * @return array<string, int|bool|string>
     */
    private function scalars(array $record): array
    {
        $kept = [];
        foreach ($record as $key => $value) {
            if (is_int($value) || is_bool($value) || is_string($value)) {
                $kept[(string)$key] = $value;
            }
        }

        return $kept;
    }
}
