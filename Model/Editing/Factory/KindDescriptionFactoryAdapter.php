<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing\Factory;

use Hryvinskyi\MegaMenu\Model\Editing\KindDescriptionFactory;
use Hryvinskyi\MegaMenu\Model\Editing\ReferenceDescriptionFactory;
use Hryvinskyi\MegaMenu\Model\Editing\StartingPartFactory;
use Hryvinskyi\MegaMenu\Model\Editing\SubmenuDescriptionFactory;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\BlockParts;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\StartingPartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Delegates to the generated factories of the descriptions a kind answers with
 *
 * The place a block stands in is the one place every kind of block stands in, so a kind of block does not repeat it.
 */
class KindDescriptionFactoryAdapter implements KindDescriptionFactoryInterface
{
    /**
     * @param KindDescriptionFactory $kinds
     * @param SubmenuDescriptionFactory $submenus
     * @param ReferenceDescriptionFactory $references
     * @param StartingPartFactory $startingParts
     */
    public function __construct(
        private readonly KindDescriptionFactory $kinds,
        private readonly SubmenuDescriptionFactory $submenus,
        private readonly ReferenceDescriptionFactory $references,
        private readonly StartingPartFactory $startingParts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function kind(
        string $code,
        string $label,
        string $icon,
        array $fields,
        array $places,
        ?Place $placeOfChildren = null,
        array $startingValues = [],
        array $startingChildren = [],
        ?string $submenuField = null,
        array $designFields = []
    ): KindDescriptionInterface {
        return $this->kinds->create([
            'code' => $code,
            'label' => $label,
            'icon' => $icon,
            'fields' => $fields,
            'places' => $places,
            'placeOfChildren' => $placeOfChildren,
            'startingValues' => $startingValues,
            'startingChildren' => $startingChildren,
            'submenuField' => $submenuField,
            'designFields' => $designFields,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function block(
        string $code,
        string $label,
        string $icon,
        array $fields,
        ?Place $placeOfChildren = null,
        array $startingValues = [],
        array $designFields = []
    ): KindDescriptionInterface {
        return $this->kinds->create([
            'code' => $code,
            'label' => $label,
            'icon' => $icon,
            'fields' => $fields,
            'places' => [BlockParts::PLACE],
            'placeOfChildren' => $placeOfChildren,
            'startingValues' => $startingValues,
            'designFields' => $designFields,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function submenu(
        string $code,
        string $label,
        array $places,
        ?int $maxDepth = null,
        array $requiredFields = [],
        ?Place $placeOfChildren = null,
        array $startingParts = []
    ): SubmenuDescriptionInterface {
        return $this->submenus->create([
            'code' => $code,
            'label' => $label,
            'places' => $places,
            'maxDepth' => $maxDepth,
            'requiredFields' => $requiredFields,
            'placeOfChildren' => $placeOfChildren,
            'startingParts' => $startingParts,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function startingPart(
        string $kind,
        array $values = [],
        array $parts = [],
        bool $ofItemCategory = false
    ): StartingPartInterface {
        return $this->startingParts->create([
            'kind' => $kind,
            'values' => $values,
            'parts' => $parts,
            'ofItemCategory' => $ofItemCategory,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function referenceKind(string $code, string $label, array $fields = []): ReferenceDescriptionInterface
    {
        return $this->references->create(['code' => $code, 'label' => $label, 'fields' => $fields]);
    }
}
