<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Editing\FieldChoice;
use Hryvinskyi\MegaMenu\Model\Editing\FieldCondition;
use Hryvinskyi\MegaMenu\Model\Editing\FieldDescription;
use Hryvinskyi\MegaMenu\Model\Editing\KindDescription;
use Hryvinskyi\MegaMenu\Model\Editing\ReferenceDescription;
use Hryvinskyi\MegaMenu\Model\Editing\StartingPart;
use Hryvinskyi\MegaMenu\Model\Editing\SubmenuDescription;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\BlockParts;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldConditionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\StartingPartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Builds the descriptions a kind answers with, as the generated factories do in the shop
 */
class DescriptionFactoryFake implements FieldDescriptionFactoryInterface, KindDescriptionFactoryInterface
{
    /**
     * @param list<string> $icons the icons an icon field offers
     */
    public function __construct(private readonly array $icons = TreeFixture::ICONS)
    {
    }

    public function option(string $value, string $label): FieldChoiceInterface
    {
        return new FieldChoice($value, $label);
    }

    public function text(
        string $name,
        string $label,
        string $group,
        ?int $maxLength = null,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null,
        ?string $help = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Text,
            $required,
            $maxLength,
            shownWhen: $shownWhen,
            help: $help
        );
    }

    public function flag(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Flag,
            shownWhen: $shownWhen
        );
    }

    public function number(
        string $name,
        string $label,
        string $group,
        ?int $minimum = null,
        ?int $maximum = null,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Number,
            $required,
            null,
            $minimum,
            $maximum,
            shownWhen: $shownWhen
        );
    }

    public function choice(
        string $name,
        string $label,
        string $group,
        array $choices,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Choice,
            $required,
            null,
            null,
            null,
            $choices,
            shownWhen: $shownWhen
        );
    }

    public function titles(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null,
        ?string $fallbackField = null,
        ?string $help = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Titles,
            shownWhen: $shownWhen,
            fallbackField: $fallbackField,
            help: $help
        );
    }

    public function reference(
        string $name,
        string $label,
        string $group,
        array $kinds,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null,
        ?string $help = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Reference,
            $required,
            null,
            null,
            null,
            [],
            $kinds,
            shownWhen: $shownWhen,
            help: $help
        );
    }

    public function rule(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Rule,
            shownWhen: $shownWhen
        );
    }

    public function screens(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Screens,
            shownWhen: $shownWhen
        );
    }

    public function widths(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Widths,
            shownWhen: $shownWhen
        );
    }

    public function record(
        string $name,
        string $label,
        string $group,
        array $fields,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Record,
            $required,
            null,
            null,
            null,
            [],
            [],
            $fields,
            shownWhen: $shownWhen
        );
    }

    public function records(
        string $name,
        string $label,
        string $group,
        array $fields,
        string $keyField,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::RecordList,
            false,
            null,
            null,
            null,
            [],
            [],
            $fields,
            $keyField,
            shownWhen: $shownWhen
        );
    }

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
        return new KindDescription(
            $code,
            $label,
            $icon,
            $fields,
            $places,
            $placeOfChildren,
            $startingValues,
            $startingChildren,
            $submenuField,
            $designFields
        );
    }

    public function block(
        string $code,
        string $label,
        string $icon,
        array $fields,
        ?Place $placeOfChildren = null,
        array $startingValues = [],
        array $designFields = []
    ): KindDescriptionInterface {
        return new KindDescription(
            $code,
            $label,
            $icon,
            $fields,
            [BlockParts::PLACE],
            $placeOfChildren,
            $startingValues,
            [],
            null,
            $designFields
        );
    }

    public function submenu(
        string $code,
        string $label,
        array $places,
        ?int $maxDepth = null,
        array $requiredFields = [],
        ?Place $placeOfChildren = null,
        array $startingParts = []
    ): SubmenuDescriptionInterface {
        return new SubmenuDescription(
            $code,
            $label,
            $places,
            $maxDepth,
            $requiredFields,
            $placeOfChildren,
            $startingParts
        );
    }

    public function startingPart(
        string $kind,
        array $values = [],
        array $parts = [],
        bool $ofItemCategory = false
    ): StartingPartInterface {
        return new StartingPart($kind, $values, $parts, $ofItemCategory);
    }

    public function referenceKind(string $code, string $label, array $fields = []): ReferenceDescriptionInterface
    {
        return new ReferenceDescription($code, $label, $fields);
    }

    /**
     * @inheritDoc
     */
    public function colour(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription($name, $label, $group, FieldType::Colour, shownWhen: $shownWhen);
    }

    /**
     * @inheritDoc
     */
    public function icon(
        string $name,
        string $label,
        string $group,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription(
            $name,
            $label,
            $group,
            FieldType::Icon,
            $required,
            choices: array_map(
                fn (string $icon): FieldChoiceInterface => $this->option($icon, str_replace('_', ' ', $icon)),
                $this->icons
            ),
            shownWhen: $shownWhen
        );
    }

    /**
     * @inheritDoc
     */
    public function picture(
        string $name,
        string $label,
        string $group,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription($name, $label, $group, FieldType::Picture, $required, shownWhen: $shownWhen);
    }

    /**
     * @inheritDoc
     */
    public function shownPicture(
        string $name,
        string $label,
        string $group,
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return new FieldDescription($name, $label, $group, FieldType::ShownPicture, $required, shownWhen: $shownWhen);
    }

    /**
     * @inheritDoc
     */
    public function condition(array $places = [], array $values = []): FieldConditionInterface
    {
        return new FieldCondition($places, $values);
    }
}
