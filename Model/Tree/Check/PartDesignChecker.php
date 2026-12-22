<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Check;

use Hryvinskyi\MegaMenu\Model\Tree\Check\Design\DesignValueInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldConditionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * Checks a part's own design against the design fields its kind describes, and gives it back as it is kept
 *
 * The design is an object of the described fields; a field that holds fields of its own is an object of those. An
 * empty value — an empty text, null, false, an object left empty — is dropped, and a design left empty is nothing.
 * A key no field describes, a value its field does not allow, a member a record requires and lacks, and a design on
 * a part whose kind describes none are refused with the value's place in the document. `py` follows `px`: it is
 * kept only beside a `px` of the same value, which is how one control writes both.
 *
 * The conditions under which a screen shows a field are the screen's, and the check does not apply them: a value a
 * screen no longer shows, such as the panel of an item whose submenu became a dropdown, is kept, and the storefront
 * leaves unused what does not apply where the part stands. They decide only between two fields of one name, which
 * the kind tells apart by them: the field whose condition holds checks the value, its places against where the part
 * stands (every place, when that is not known) and its values against the values beside it in the same object.
 *
 * Each value is checked by the check registered for its field's type; a type with no check fails loudly.
 */
class PartDesignChecker
{
    /**
     * A field kept only beside another of the same value → that other
     */
    private const FOLLOWING = ['py' => 'px'];

    /**
     * @var array<string, list<FieldDescriptionInterface>>|null Kind code → its design fields, once read
     */
    private ?array $fields = null;

    /**
     * @param PartKinds $kinds
     * @param array<string,DesignValueInterface> $values the check of each type of field, by the type's value
     */
    public function __construct(
        private readonly PartKinds $kinds,
        private readonly array $values = []
    ) {
    }

    /**
     * Get a part's own design as it is kept, or refuse it
     *
     * @param string $code the part's kind
     * @param mixed $design the stored design, as it was read
     * @param Place|null $place where the part stands; null when that is not known
     * @param string $path the place of the design in the document
     * @return array<string, int|bool|string|array<string, int|bool|string>> Empty for no design
     * @throws InvalidTreeException
     */
    public function check(string $code, mixed $design, ?Place $place, string $path): array
    {
        if ($this->isEmpty($design)) {
            return [];
        }
        if (!$this->isObject($design)) {
            throw new InvalidTreeException(__('A design of its own is an object.'), $path);
        }
        $fields = $this->fieldsOf($code);
        if ($fields === []) {
            if ($this->withoutEmpties($design) !== []) {
                throw new InvalidTreeException(__('A part of the kind "%1" has no design of its own.', $code), $path);
            }

            return [];
        }
        $checked = [];
        foreach ($this->object($design, $fields, $place, $path) as $key => $value) {
            if (is_array($value)) {
                $checked[$key] = $this->flat($value, $path . '.' . $key);
                continue;
            }
            $checked[$key] = $value;
        }

        return $checked;
    }

    /**
     * The values of one object of a design, each checked by its field, the empty ones left out
     *
     * @param array<array-key,mixed> $object
     * @param list<FieldDescriptionInterface> $fields
     * @param Place|null $place
     * @param string $path
     * @return array<string, int|bool|string|array<array-key, mixed>>
     * @throws InvalidTreeException
     */
    private function object(array $object, array $fields, ?Place $place, string $path): array
    {
        $object = $this->withoutEmpties($object);
        if ($object === []) {
            return [];
        }
        foreach ($fields as $field) {
            if ($field->isRequired() && !array_key_exists($field->getName(), $object)) {
                throw new InvalidTreeException(
                    __('The field "%1" is required.', $field->getName()),
                    $path . '.' . $field->getName()
                );
            }
        }
        $checked = [];
        foreach ($object as $key => $value) {
            $key = (string)$key;
            $at = $path . '.' . $key;
            $kept = $this->value($this->named($fields, $key, $at), $value, $object, $place, $at);
            if ($kept !== []) {
                $checked[$key] = $kept;
            }
        }
        foreach (self::FOLLOWING as $follower => $leader) {
            if (isset($checked[$follower]) && ($checked[$leader] ?? null) !== $checked[$follower]) {
                throw new InvalidTreeException(
                    __('"%1" is kept only beside a "%2" of the same value.', $follower, $leader),
                    $path . '.' . $follower
                );
            }
        }

        return $checked;
    }

    /**
     * One value, checked by the first of the fields of its name whose condition holds and that accepts it
     *
     * @param list<FieldDescriptionInterface> $candidates
     * @param mixed $value
     * @param array<array-key,mixed> $siblings
     * @param Place|null $place
     * @param string $at
     * @return int|bool|string|array<array-key, mixed>
     * @throws InvalidTreeException
     */
    private function value(
        array $candidates,
        mixed $value,
        array $siblings,
        ?Place $place,
        string $at
    ): int|bool|string|array {
        if (count($candidates) > 1) {
            $candidates = array_values(array_filter(
                $candidates,
                fn (FieldDescriptionInterface $field): bool => $this->holds($field->getShownWhen(), $siblings, $place)
            ));
            if ($candidates === []) {
                throw new InvalidTreeException(__('This part takes no such value where it stands.'), $at);
            }
        }
        $refusal = null;
        foreach ($candidates as $field) {
            try {
                return $this->checkedBy($field, $value, $siblings, $place, $at);
            } catch (InvalidTreeException $e) {
                $refusal ??= $e;
            }
        }

        throw $refusal ?? new InvalidTreeException(__('This part takes no such value where it stands.'), $at);
    }

    /**
     * One value checked by one field: a record by its member fields, any other by the check of its type
     *
     * @param FieldDescriptionInterface $field
     * @param mixed $value
     * @param array<array-key,mixed> $siblings
     * @param Place|null $place
     * @param string $at
     * @return int|bool|string|array<array-key, mixed>
     * @throws InvalidTreeException
     */
    private function checkedBy(
        FieldDescriptionInterface $field,
        mixed $value,
        array $siblings,
        ?Place $place,
        string $at
    ): int|bool|string|array {
        if ($field->getFields() !== []) {
            if (!$this->isObject($value)) {
                throw new InvalidTreeException(__('An object is expected here.'), $at);
            }

            return $this->object($value, $field->getFields(), $place, $at);
        }
        $type = $field->getType()->value;
        $check = $this->values[$type]
            ?? throw new \LogicException(sprintf('No check of a design value of the type "%s" is registered.', $type));

        return $check->check($field, $value, $at, $siblings);
    }

    /**
     * The fields of this name, or a refusal when none has it
     *
     * @param list<FieldDescriptionInterface> $fields
     * @param string $name
     * @param string $at
     * @return list<FieldDescriptionInterface>
     * @throws InvalidTreeException
     */
    private function named(array $fields, string $name, string $at): array
    {
        $named = array_values(array_filter(
            $fields,
            static fn (FieldDescriptionInterface $field): bool => $field->getName() === $name
        ));
        if ($named === [] && !isset(self::FOLLOWING[$name])) {
            throw new InvalidTreeException(__('This design takes no field "%1".', $name), $at);
        }

        return $named === [] ? $this->named($fields, self::FOLLOWING[$name], $at) : $named;
    }

    /**
     * Whether a field's condition holds where the part stands and beside the values given
     *
     * @param FieldConditionInterface|null $condition
     * @param array<array-key,mixed> $siblings
     * @param Place|null $place
     * @return bool
     */
    private function holds(?FieldConditionInterface $condition, array $siblings, ?Place $place): bool
    {
        if ($condition === null) {
            return true;
        }
        $places = $condition->getPlaces();
        if ($place !== null && $places !== [] && !in_array($place, $places, true)) {
            return false;
        }
        foreach ($condition->getValues() as $name => $values) {
            $sibling = $siblings[$name] ?? null;
            if (!is_scalar($sibling) || !in_array((string)$sibling, $values, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * A record of a design, whose members are values and never records of their own
     *
     * @param array<array-key,mixed> $record
     * @param string $path
     * @return array<string, int|bool|string>
     * @throws InvalidTreeException
     */
    private function flat(array $record, string $path): array
    {
        $flat = [];
        foreach ($record as $key => $value) {
            if (!is_int($value) && !is_bool($value) && !is_string($value)) {
                throw new InvalidTreeException(__('A record of a design holds no record.'), $path . '.' . $key);
            }
            $flat[(string)$key] = $value;
        }

        return $flat;
    }

    /**
     * The design fields of a kind, read once from every kind's description
     *
     * @param string $code
     * @return list<FieldDescriptionInterface>
     */
    private function fieldsOf(string $code): array
    {
        if ($this->fields === null) {
            $this->fields = [];
            foreach ($this->kinds->describeAll() as $description) {
                $this->fields[$description->getCode()] = $description->getDesignFields();
            }
        }

        return $this->fields[$code] ?? [];
    }

    /**
     * An object without its empty values
     *
     * @param array<array-key,mixed> $object
     * @return array<array-key, mixed>
     */
    private function withoutEmpties(array $object): array
    {
        return array_filter($object, fn (mixed $value): bool => !$this->isEmpty($value));
    }

    /**
     * Whether a value is one a design leaves out
     *
     * @param mixed $value
     * @return bool
     */
    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === false || $value === [];
    }

    /**
     * Whether a decoded value is an object of the stored form
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true array<array-key, mixed> $value
     */
    private function isObject(mixed $value): bool
    {
        return is_array($value) && ($value === [] || !array_is_list($value));
    }
}
