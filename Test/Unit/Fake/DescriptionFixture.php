<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Editing\KindDescriptions;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Model\Reference\LinkKinds;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\SubmenuStructures;
use Hryvinskyi\MegaMenu\Model\Tree\Check\PartDesignChecker;
use Hryvinskyi\MegaMenu\Model\Tree\TreeParser;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\StartingPartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Every kind the shop registers, each the real one, with the descriptions they answer with
 *
 * The product sources the shop has are the one the pool below registers, so a products block offers a choice.
 */
class DescriptionFixture
{
    /**
     * The one product source this shop registers
     */
    public const SOURCE = 'picked';

    /**
     * The category the item of a new submenu leads to
     */
    public const ITEM_CATEGORY = 3;

    /**
     * The orders a category group may put its categories in, as the container registers them
     */
    public const ORDERS = ['pos', 'name', 'count'];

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
     * @var PartDesignChecker
     */
    public readonly PartDesignChecker $designs;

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
        $this->submenus = TreeFixture::submenuStructures(
            new ProductSources([new ProductSourceFake(self::SOURCE)])
        );
        $this->references = ReferenceKindsFixture::kinds();
        $this->descriptions = new KindDescriptions($this->parts, $this->submenus, $this->references);
        $this->parser = TreeFixture::parserOver($this->parts);
        $this->designs = TreeFixture::designChecker($this->parts);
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
     * The stored form of the parts a submenu starts with, under an item whose category has subcategories
     *
     * A part of that category's own takes it for the reference its kind requires, as a screen that knows the
     * catalogue gives it.
     *
     * @param string $submenu
     * @return list<array<string,mixed>>
     */
    public function startOf(string $submenu): array
    {
        foreach ($this->descriptions->submenus() as $description) {
            if ($description->getCode() === $submenu) {
                return $this->started($description->getStartingParts(), 'p');
            }
        }

        throw new \LogicException(sprintf('No shape of submenu is described as "%s".', $submenu));
    }

    /**
     * The stored form of parts a submenu starts with
     *
     * @param list<StartingPartInterface> $parts
     * @param string $id What the id of each starts with
     * @return list<array<string,mixed>>
     */
    private function started(array $parts, string $id): array
    {
        $stored = [];
        foreach ($parts as $at => $part) {
            $values = $part->getValues();
            foreach ($part->isOfItemCategory() ? $this->partKind($part->getKind())->getFields() : [] as $field) {
                if ($field->isRequired() && $field->getType() === FieldType::Reference) {
                    $values[$field->getName()] = ['k' => 'cat', 'id' => self::ITEM_CATEGORY];
                }
            }
            $kids = $this->started($part->getParts(), $id . $at);
            $values += $kids === [] ? [] : ['kids' => $kids];
            $stored[] = ['id' => $id . $at, 'k' => $part->getKind()] + $values;
        }

        return $stored;
    }

    /**
     * A value the field's own description allows
     *
     * @param FieldDescriptionInterface $field
     * @return mixed
     */
    public function value(FieldDescriptionInterface $field): mixed
    {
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
            FieldType::Colour => '#a13a1c',
            FieldType::Icon => $field->getChoices()[0]->getValue(),
            FieldType::Picture => 'wysiwyg/a.jpg',
            FieldType::ShownPicture => ['file' => 'wysiwyg/a.jpg', 'w' => 280, 'h' => 350],
        };
    }

    /**
     * Every value a field of a design offers, as it is stored: a choice written in digits is a number
     *
     * @param FieldDescriptionInterface $field
     * @return list<mixed>
     */
    public function offered(FieldDescriptionInterface $field): array
    {
        return match ($field->getType()) {
            FieldType::Choice, FieldType::Icon => array_map(
                static fn (object $choice): string|int => ctype_digit($choice->getValue())
                    ? (int)$choice->getValue()
                    : $choice->getValue(),
                $field->getChoices()
            ),
            FieldType::Picture => ['wysiwyg/a.jpg', 'mega_menu/b.PNG'],
            default => [$this->value($field)],
        };
    }

    /**
     * A value of the field's type that the field does not offer; 17 is no size, weight, spacing or corner
     *
     * @param FieldDescriptionInterface $field
     * @return mixed
     */
    public function outside(FieldDescriptionInterface $field): mixed
    {
        $numbers = array_filter(
            $field->getChoices(),
            static fn (object $choice): bool => ctype_digit($choice->getValue())
        );

        return match ($field->getType()) {
            FieldType::Choice => $numbers === [] ? 'not-a-choice' : 17,
            FieldType::Colour => 'red',
            FieldType::Icon => 'not_an_icon',
            FieldType::Picture => 'mega_menu/a.svg',
            FieldType::Flag => 'yes',
            default => throw new \LogicException(sprintf('A design field of the type "%s".', $field->getType()->value)),
        };
    }

    /**
     * The place a design field is shown in: the first its condition names, else the first of its kind
     *
     * @param KindDescriptionInterface $kind
     * @param FieldDescriptionInterface $field
     * @return Place
     */
    public function placeOf(KindDescriptionInterface $kind, FieldDescriptionInterface $field): Place
    {
        return $field->getShownWhen()?->getPlaces()[0] ?? $kind->getPlaces()[0];
    }

    /**
     * One record of a field that holds records, with a value for each of its required fields
     *
     * Beside the members given, each required member takes a value of the first field of its name whose condition
     * the record meets, so a member shown for one value of a sibling takes a value of its own kind.
     *
     * @param FieldDescriptionInterface $field
     * @param array<string,mixed> $given
     * @return array<string,mixed>
     */
    public function recordOf(FieldDescriptionInterface $field, array $given = []): array
    {
        $record = $given;
        $chosen = [];
        foreach ($field->getFields() as $member) {
            $name = $member->getName();
            if (!$member->isRequired() || array_key_exists($name, $given) || isset($chosen[$name])) {
                continue;
            }
            $named = array_filter(
                $field->getFields(),
                static fn (FieldDescriptionInterface $other): bool => $other->getName() === $name
            );
            $meeting = array_filter($named, static function (FieldDescriptionInterface $other) use ($record): bool {
                foreach ($other->getShownWhen()?->getValues() ?? [] as $sibling => $values) {
                    if (!in_array($record[$sibling] ?? null, $values, true)) {
                        return false;
                    }
                }

                return true;
            });
            $record[$name] = $this->value(array_values($meeting === [] ? $named : $meeting)[0]);
            $chosen[$name] = true;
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
