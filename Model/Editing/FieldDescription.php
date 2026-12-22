<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldConditionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;

/**
 * One field of a part, as the kind that owns it describes it
 *
 * The limits belong to the types that have them; a field of any other type carries nothing for them. The section is
 * the part of a form the field stands in, empty for the one a screen prints with no heading.
 */
class FieldDescription implements FieldDescriptionInterface
{
    /**
     * @var list<FieldChoiceInterface>
     */
    private readonly array $choices;

    /**
     * @var list<string>
     */
    private readonly array $referenceKinds;

    /**
     * @var list<FieldDescriptionInterface>
     */
    private readonly array $fields;

    /**
     * @param string $name
     * @param string $label
     * @param string $group
     * @param FieldType $type
     * @param bool $required
     * @param int|null $maxLength
     * @param int|null $minimum
     * @param int|null $maximum
     * @param array<array-key,FieldChoiceInterface> $choices
     * @param array<array-key,string> $referenceKinds
     * @param array<array-key,FieldDescriptionInterface> $fields
     * @param string|null $keyField
     * @param FieldConditionInterface|null $shownWhen
     * @param string|null $fallbackField
     * @param string|null $help
     */
    public function __construct(
        private readonly string $name,
        private readonly string $label,
        private readonly string $group,
        private readonly FieldType $type,
        private readonly bool $required = false,
        private readonly ?int $maxLength = null,
        private readonly ?int $minimum = null,
        private readonly ?int $maximum = null,
        array $choices = [],
        array $referenceKinds = [],
        array $fields = [],
        private readonly ?string $keyField = null,
        private readonly ?FieldConditionInterface $shownWhen = null,
        private readonly ?string $fallbackField = null,
        private readonly ?string $help = null
    ) {
        $this->choices = array_values($choices);
        $this->referenceKinds = array_values($referenceKinds);
        $this->fields = array_values($fields);
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getGroup(): string
    {
        return $this->group;
    }

    /**
     * @inheritDoc
     */
    public function getType(): FieldType
    {
        return $this->type;
    }

    /**
     * @inheritDoc
     */
    public function isRequired(): bool
    {
        return $this->required;
    }

    /**
     * @inheritDoc
     */
    public function getMaxLength(): ?int
    {
        return $this->maxLength;
    }

    /**
     * @inheritDoc
     */
    public function getMinimum(): ?int
    {
        return $this->minimum;
    }

    /**
     * @inheritDoc
     */
    public function getMaximum(): ?int
    {
        return $this->maximum;
    }

    /**
     * @inheritDoc
     */
    public function getChoices(): array
    {
        return $this->choices;
    }

    /**
     * @inheritDoc
     */
    public function getReferenceKinds(): array
    {
        return $this->referenceKinds;
    }

    /**
     * @inheritDoc
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * @inheritDoc
     */
    public function getKeyField(): ?string
    {
        return $this->keyField;
    }

    /**
     * @inheritDoc
     */
    public function getFallbackField(): ?string
    {
        return $this->fallbackField;
    }

    /**
     * @inheritDoc
     */
    public function getHelp(): ?string
    {
        return $this->help;
    }

    /**
     * @inheritDoc
     */
    public function getShownWhen(): ?FieldConditionInterface
    {
        return $this->shownWhen;
    }
}
