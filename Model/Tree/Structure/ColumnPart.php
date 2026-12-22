<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Hryvinskyi\MegaMenuApi\Api\Tree\StructuralKindInterface;

/**
 * A column of a panel, so many twelfths wide, holding blocks
 *
 * A new column is the whole width of the panel, which the person narrows to put another beside it.
 */
class ColumnPart implements StructuralKindInterface
{
    /**
     * The code a column's `k` field names
     */
    public const CODE = 'col';

    /**
     * The glyph a screen draws a column's rows with
     */
    private const ICON = 'view_column';

    /**
     * The width of a whole panel, which a column cannot exceed
     */
    public const MAX_WIDTH = 12;

    private const FIELDS = ['w', 'bw', 'hide'];
    private const MIN_WIDTH = 1;

    /**
     * @param FieldChecker $fields
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     * @param CommonFields $common
     * @param DesignFields $design
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CommonFields $common,
        private readonly DesignFields $design
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getFieldOrder(): ?array
    {
        return self::FIELDS;
    }

    /**
     * @inheritDoc
     */
    public function checkPlace(ValuesInterface $values, Place $place, int $depth, string $path): void
    {
        if ($place !== Place::Panel) {
            throw new InvalidTreeException(__('A column stands in a panel.'), $path);
        }
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(ValuesInterface $values): ?Place
    {
        return Place::Column;
    }

    /**
     * @inheritDoc
     */
    public function holdsParts(ValuesInterface $values): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function check(PartInterface $part, string $path): void
    {
        $values = $part->getValues();
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->required($values, 'w', $path);
        $this->fields->number($values, 'w', self::MIN_WIDTH, self::MAX_WIDTH, $path);
        $this->fields->widths($values, 'bw', $path);
        $this->fields->screens($values, 'hide', $path);
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $column = (string)__('Column');

        return $this->kinds->kind(
            self::CODE,
            $column,
            self::ICON,
            [
                $this->descriptions->number(
                    'w',
                    (string)__('Width in twelfths'),
                    $column,
                    self::MIN_WIDTH,
                    self::MAX_WIDTH,
                    true
                ),
                $this->descriptions->widths('bw', (string)__('Width per screen'), $column),
                $this->common->hiddenScreens($column),
            ],
            [Place::Panel],
            Place::Column,
            ['w' => self::MAX_WIDTH],
            [],
            null,
            $this->design->ofColumn()
        );
    }
}
