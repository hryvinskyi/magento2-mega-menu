<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing\Factory;

use Hryvinskyi\MegaMenu\Model\Editing\FieldChoiceFactory;
use Hryvinskyi\MegaMenu\Model\Editing\FieldDescriptionFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;

/**
 * Delegates to the generated factories of field descriptions, one method per thing a field may hold
 */
class FieldDescriptionFactoryAdapter implements FieldDescriptionFactoryInterface
{
    /**
     * @param FieldDescriptionFactory $fields
     * @param FieldChoiceFactory $choices
     */
    public function __construct(
        private readonly FieldDescriptionFactory $fields,
        private readonly FieldChoiceFactory $choices
    ) {
    }

    /**
     * @inheritDoc
     */
    public function option(string $value, string $label): FieldChoiceInterface
    {
        return $this->choices->create(['value' => $value, 'label' => $label]);
    }

    /**
     * @inheritDoc
     */
    public function text(
        string $name,
        string $label,
        string $group,
        ?int $maxLength = null,
        bool $required = false
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Text,
            'required' => $required,
            'maxLength' => $maxLength,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function flag(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Flag,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function number(
        string $name,
        string $label,
        string $group,
        ?int $minimum = null,
        ?int $maximum = null,
        bool $required = false
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Number,
            'required' => $required,
            'minimum' => $minimum,
            'maximum' => $maximum,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function choice(
        string $name,
        string $label,
        string $group,
        array $choices,
        bool $required = false
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Choice,
            'required' => $required,
            'choices' => $choices,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function titles(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Titles,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function reference(
        string $name,
        string $label,
        string $group,
        array $kinds,
        bool $required = false
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Reference,
            'required' => $required,
            'referenceKinds' => $kinds,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function rule(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Rule,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function screens(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Screens,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function widths(string $name, string $label, string $group): FieldDescriptionInterface
    {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Widths,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function record(
        string $name,
        string $label,
        string $group,
        array $fields,
        bool $required = false
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::Record,
            'required' => $required,
            'fields' => $fields,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function records(
        string $name,
        string $label,
        string $group,
        array $fields,
        string $keyField
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'type' => FieldType::RecordList,
            'fields' => $fields,
            'keyField' => $keyField,
        ]);
    }
}
