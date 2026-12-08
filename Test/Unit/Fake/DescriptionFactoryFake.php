<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Editing\FieldChoice;
use Hryvinskyi\MegaMenu\Model\Editing\FieldDescription;
use Hryvinskyi\MegaMenu\Model\Editing\KindDescription;
use Hryvinskyi\MegaMenu\Model\Editing\ReferenceDescription;
use Hryvinskyi\MegaMenu\Model\Editing\SubmenuDescription;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\BlockParts;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Builds the descriptions a kind answers with, as the generated factories do in the shop
 */
class DescriptionFactoryFake implements FieldDescriptionFactoryInterface, KindDescriptionFactoryInterface
{
    public function option(string $value, string $label): FieldChoiceInterface
    {
        return new FieldChoice($value, $label);
    }

    public function text(
        string $name,
        string $label,
        string $group,
        ?int $maxLength = null,
        bool $required = false
    ): FieldDescriptionInterface {
        return new FieldDescription($name, $label, $group, FieldType::Text, $required, $maxLength);
    }

    public function flag(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return new FieldDescription($name, $label, $group, FieldType::Flag);
    }

    public function number(
        string $name,
        string $label,
        string $group,
        ?int $minimum = null,
        ?int $maximum = null,
        bool $required = false
    ): FieldDescriptionInterface {
        return new FieldDescription($name, $label, $group, FieldType::Number, $required, null, $minimum, $maximum);
    }

    public function choice(
        string $name,
        string $label,
        string $group,
        array $choices,
        bool $required = false
    ): FieldDescriptionInterface {
        return new FieldDescription($name, $label, $group, FieldType::Choice, $required, null, null, null, $choices);
    }

    public function titles(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return new FieldDescription($name, $label, $group, FieldType::Titles);
    }

    public function reference(
        string $name,
        string $label,
        string $group,
        array $kinds,
        bool $required = false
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
            $kinds
        );
    }

    public function rule(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return new FieldDescription($name, $label, $group, FieldType::Rule);
    }

    public function screens(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return new FieldDescription($name, $label, $group, FieldType::Screens);
    }

    public function widths(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return new FieldDescription($name, $label, $group, FieldType::Widths);
    }

    public function record(
        string $name,
        string $label,
        string $group,
        array $fields,
        bool $required = false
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
            $fields
        );
    }

    public function records(
        string $name,
        string $label,
        string $group,
        array $fields,
        string $keyField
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
            $keyField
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
        ?string $submenuField = null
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
            $submenuField
        );
    }

    public function block(
        string $code,
        string $label,
        string $icon,
        array $fields,
        ?Place $placeOfChildren = null,
        array $startingValues = []
    ): KindDescriptionInterface {
        return new KindDescription(
            $code,
            $label,
            $icon,
            $fields,
            [BlockParts::PLACE],
            $placeOfChildren,
            $startingValues
        );
    }

    public function submenu(
        string $code,
        string $label,
        array $places,
        ?int $maxDepth = null,
        array $requiredFields = [],
        ?Place $placeOfChildren = null,
        array $startingChildren = []
    ): SubmenuDescriptionInterface {
        return new SubmenuDescription(
            $code,
            $label,
            $places,
            $maxDepth,
            $requiredFields,
            $placeOfChildren,
            $startingChildren
        );
    }

    public function referenceKind(string $code, string $label, array $fields = []): ReferenceDescriptionInterface
    {
        return new ReferenceDescription($code, $label, $fields);
    }
}
