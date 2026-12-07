<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Editing\KindDescriptions;
use Hryvinskyi\MegaMenu\Model\Reference\LinkKinds;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\SubmenuStructures;
use Hryvinskyi\MegaMenu\Model\Tree\TreeParser;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;

/**
 * Every kind the shop registers, each the real one, with the descriptions they answer with
 *
 * The product sources the shop has are the one the pool below registers, so a products block offers a choice. A
 * field whose written form no field type carries — a path, an identifier, an attribute code — takes its value from
 * `$forms`, keyed by the field's name.
 */
class DescriptionFixture
{
    /**
     * The one product source this shop registers
     */
    public const SOURCE = 'picked';

    /**
     * The orders a category group may put its categories in, as the container registers them
     */
    public const ORDERS = ['pos', 'name', 'count'];

    /**
     * A value for a field whose written form its description cannot carry, by the field's name
     *
     * @var array<string,string>
     */
    public array $forms = ['file' => 'mega_menu/banner.jpg'];

    /**
     * @var PartKinds
     */
    public readonly PartKinds $parts;

    /**
     * @var SubmenuStructures
     */
    public readonly SubmenuStructures $submenus;

    /**
     * @var LinkKinds
     */
    public readonly LinkKinds $references;

    /**
     * @var KindDescriptions
     */
    public readonly KindDescriptions $descriptions;

    /**
     * @var TreeParser
     */
    public readonly TreeParser $parser;

    /**
     * @var ValuesReader
     */
    private readonly ValuesReader $values;

    /**
     * @param list<BlockKindInterface> $blocks kinds of block beside the shop's own six
     */
    public function __construct(array $blocks = [])
    {
        $shop = new WriteFixture();
        $shop->source(new ProductSourceFake(self::SOURCE));
        foreach ($blocks as $block) {
            $shop->block($block);
        }
        $this->parts = TreeFixture::partKindsOver($shop->blockKinds());
        $this->submenus = TreeFixture::submenuStructures();
        $this->references = ReferenceKindsFixture::kinds();
        $this->descriptions = new KindDescriptions($this->parts, $this->submenus, $this->references);
        $this->parser = TreeFixture::parserOver($this->parts);
        $this->values = new ValuesReader(new TreeFactoryFake());
    }

    /**
     * The codes of a list of descriptions, in order
     *
     * @param list<
     *     KindDescriptionInterface|SubmenuDescriptionInterface|ReferenceDescriptionInterface
     * > $descriptions
     * @return list<string>
     */
    public static function codes(array $descriptions): array
    {
        $codes = array_map(
            static fn (object $description): string => $description->getCode(),
            $descriptions
        );
        sort($codes);

        return $codes;
    }

    /**
     * The description of the kind of part with this code
     *
     * @param string $code
     * @return KindDescriptionInterface
     */
    public function partKind(string $code): KindDescriptionInterface
    {
        foreach ($this->descriptions->parts() as $description) {
            if ($description->getCode() === $code) {
                return $description;
            }
        }

        throw new \LogicException(sprintf('No kind of part is described as "%s".', $code));
    }

    /**
     * The field of a kind's description with this name
     *
     * @param KindDescriptionInterface $kind
     * @param string $name
     * @return FieldDescriptionInterface
     */
    public function field(KindDescriptionInterface $kind, string $name): FieldDescriptionInterface
    {
        foreach ($kind->getFields() as $field) {
            if ($field->getName() === $name) {
                return $field;
            }
        }

        throw new \LogicException(sprintf('The kind "%s" describes no field "%s".', $kind->getCode(), $name));
    }

    /**
     * The values a new part of this kind starts with, with a value for every required field they leave out
     *
     * @param KindDescriptionInterface $kind
     * @return array<string,mixed>
     */
    public function filled(KindDescriptionInterface $kind): array
    {
        $values = $kind->getStartingValues();
        foreach ($kind->getFields() as $field) {
            if ($field->isRequired() && !array_key_exists($field->getName(), $values)) {
                $values[$field->getName()] = $this->value($field);
            }
        }

        return $values;
    }

    /**
     * A value for each field the shape of submenu with this code needs of the item that opens it
     *
     * @param KindDescriptionInterface $kind the kind of the item
     * @param string $submenu
     * @return array<string,mixed>
     */
    public function submenuFields(KindDescriptionInterface $kind, string $submenu): array
    {
        $values = [];
        foreach ($this->descriptions->submenus() as $description) {
            if ($description->getCode() !== $submenu) {
                continue;
            }
            foreach ($description->getRequiredFields() as $name) {
                $values[$name] = $this->value($this->field($kind, $name));
            }
        }

        return $values;
    }

    /**
     * A value the field's own description allows
     *
     * @param FieldDescriptionInterface $field
     * @return mixed
     */
    public function value(FieldDescriptionInterface $field): mixed
    {
        if (isset($this->forms[$field->getName()])) {
            return $this->forms[$field->getName()];
        }

        return match ($field->getType()) {
            FieldType::Text => str_repeat('a', min(5, $field->getMaxLength() ?? 5)),
            FieldType::Flag => true,
            FieldType::Number => $field->getMinimum() ?? 0,
            FieldType::Choice => $field->getChoices()[0]->getValue(),
            FieldType::Titles => ['*' => 'A title'],
            FieldType::Reference => $this->referenceOf($field->getReferenceKinds()[0]),
            FieldType::Rule => null,
            FieldType::Screens, FieldType::Widths => [],
            FieldType::Record => $this->recordOf($field),
            FieldType::RecordList => [$this->recordOf($field)],
        };
    }

    /**
     * One record of a field that holds records, with a value for each of its required fields
     *
     * @param FieldDescriptionInterface $field
     * @return array<string,mixed>
     */
    public function recordOf(FieldDescriptionInterface $field): array
    {
        $record = [];
        foreach ($field->getFields() as $member) {
            if ($member->isRequired()) {
                $record[$member->getName()] = $this->value($member);
            }
        }

        return $record;
    }

    /**
     * A reference of this kind, with a value for each of the fields its description requires
     *
     * @param string $code
     * @return array<string,mixed>
     */
    public function referenceOf(string $code): array
    {
        $reference = [LinkKindInterface::KIND_FIELD => $code];
        foreach ($this->descriptions->references() as $description) {
            if ($description->getCode() !== $code) {
                continue;
            }
            foreach ($description->getFields() as $field) {
                if ($field->isRequired()) {
                    $reference[$field->getName()] = $this->value($field);
                }
            }
        }

        return $reference;
    }

    /**
     * A part of this kind, as the parser would have read it
     *
     * @param string $code
     * @param array<string,mixed> $values
     * @param list<PartInterface> $children
     * @return PartInterface
     */
    public function part(string $code, array $values, array $children = []): PartInterface
    {
        return (new TreeFactoryFake())->part('p1', $code, $this->values->read($values, 'p1'), $children);
    }

    /**
     * The stored form of a part of this kind, built from what its description says a new one starts with
     *
     * @param string $code
     * @param array<string,mixed> $fields beside the ones the description gives
     * @return array<string,mixed>
     */
    public function stored(string $code, array $fields = []): array
    {
        return ['id' => 'p_' . $code, 'k' => $code] + $fields + $this->filled($this->partKind($code));
    }
}
