<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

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
 * A link chosen by hand, inside a block; the kind of block decides whether it takes links
 *
 * A new link has no target until the person chooses one, and the menu refuses to be saved until they have.
 */
class LinkPart implements StructuralKindInterface
{
    /**
     * The code a link's `k` field names
     */
    public const CODE = 'link';

    private const FIELDS = ['t', 'link', 'badge'];
    private const LINKS = ['cat', 'cms', 'url'];
    private const BADGE_LENGTH = 40;

    /**
     * @param FieldChecker $fields
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds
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
        if ($place !== Place::Block) {
            throw new InvalidTreeException(__('A link stands in a block.'), $path);
        }
    }

    /**
     * @inheritDoc
     */
    public function placeOfChildren(ValuesInterface $values): ?Place
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function holdsParts(ValuesInterface $values): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function check(PartInterface $part, string $path): void
    {
        $values = $part->getValues();
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->required($values, 'link', $path);
        $this->fields->titles($values, 't', $path);
        $this->fields->reference($values, 'link', self::LINKS, $path);
        $this->fields->text($values, 'badge', self::BADGE_LENGTH, $path);
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        return $this->kinds->kind(
            self::CODE,
            (string)__('Link'),
            [
                $this->descriptions->titles('t', (string)__('Title')),
                $this->descriptions->reference('link', (string)__('Leads to'), self::LINKS, true),
                $this->descriptions->text('badge', (string)__('Badge'), self::BADGE_LENGTH),
            ],
            [Place::Block]
        );
    }
}
