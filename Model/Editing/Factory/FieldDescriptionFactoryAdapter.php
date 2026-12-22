<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing\Factory;

use Hryvinskyi\MegaMenu\Model\Editing\FieldChoiceFactory;
use Hryvinskyi\MegaMenu\Model\Editing\FieldConditionFactory;
use Hryvinskyi\MegaMenu\Model\Editing\FieldDescriptionFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldConditionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\PartIconsInterface;

/**
 * Delegates to the generated factories of field descriptions, one method per thing a field may hold
 *
 * An icon field offers the shop's own icons, each labelled with its name, so a kind names none of them.
 */
class FieldDescriptionFactoryAdapter implements FieldDescriptionFactoryInterface
{
    /**
     * @param FieldDescriptionFactory $fields
     * @param FieldChoiceFactory $choices
     * @param FieldConditionFactory $conditions
     * @param PartIconsInterface $icons
     */
    public function __construct(
        private readonly FieldDescriptionFactory $fields,
        private readonly FieldChoiceFactory $choices,
        private readonly FieldConditionFactory $conditions,
        private readonly PartIconsInterface $icons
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
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null,
        ?string $help = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Text,
            'required' => $required,
            'maxLength' => $maxLength,
            'help' => $help,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function flag(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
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
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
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
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Choice,
            'required' => $required,
            'choices' => $choices,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function titles(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null,
        ?string $fallbackField = null,
        ?string $help = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Titles,
            'fallbackField' => $fallbackField,
            'help' => $help,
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
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null,
        ?string $help = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Reference,
            'required' => $required,
            'referenceKinds' => $kinds,
            'help' => $help,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function rule(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Rule,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function screens(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Screens,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function widths(
        string $name,
        string $label,
        string $group,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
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
        bool $required = false,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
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
        string $keyField,
        ?FieldConditionInterface $shownWhen = null
    ): FieldDescriptionInterface {
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::RecordList,
            'fields' => $fields,
            'keyField' => $keyField,
        ]);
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
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Colour,
        ]);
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
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Icon,
            'required' => $required,
            'choices' => array_map(
                fn (string $icon): FieldChoiceInterface => $this->option($icon, str_replace('_', ' ', $icon)),
                $this->icons->names()
            ),
        ]);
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
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::Picture,
            'required' => $required,
        ]);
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
        return $this->fields->create([
            'name' => $name,
            'label' => $label,
            'group' => $group,
            'shownWhen' => $shownWhen,
            'type' => FieldType::ShownPicture,
            'required' => $required,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function condition(array $places = [], array $values = []): FieldConditionInterface
    {
        return $this->conditions->create(['places' => $places, 'values' => $values]);
    }
}
