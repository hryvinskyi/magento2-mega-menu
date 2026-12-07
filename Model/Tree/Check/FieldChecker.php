<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Check;

use Hryvinskyi\MegaMenu\Model\Reference\KnownReferenceKindsInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceCheckersInterface;
use Hryvinskyi\MegaMenu\Model\Rule\RuleCheckerInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * The checks the kinds of part share, each refusing a field with its place in the document
 *
 * A check of one field passes over an absent field; required() is what refuses an absence. Every place is the
 * part's place followed by the field's name, and by the names inside the field where the fault is deeper.
 */
class FieldChecker
{
    /** `*` for the default, or a store view code: a letter, then letters, digits and underscores, in either case */
    private const TITLE_KEY = '/^(\*|[a-z][a-z0-9_]*)$/Di';

    /**
     * A breakpoint set or a breakpoint: lower-case letters and digits, at least one of them a letter, since a name
     * made only of digits would be read back as a position in a list
     */
    private const SCREEN_NAME = '/^[a-z0-9]*[a-z][a-z0-9]*$/D';

    private const TITLE_LENGTH = 255;
    private const MIN_WIDTH = 1;
    private const MAX_WIDTH = 12;

    /**
     * @param KnownReferenceKindsInterface $known
     * @param ReferenceCheckersInterface $links
     * @param RuleCheckerInterface $rules
     */
    public function __construct(
        private readonly KnownReferenceKindsInterface $known,
        private readonly ReferenceCheckersInterface $links,
        private readonly RuleCheckerInterface $rules
    ) {
    }

    /**
     * Refuse a field the part does not take
     *
     * @param ValuesInterface $values
     * @param list<string> $fields the fields it takes
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function onlyFields(ValuesInterface $values, array $fields, string $path): void
    {
        foreach ($values->keys() as $key) {
            if (!in_array($key, $fields, true)) {
                throw new InvalidTreeException(__('This part takes no field "%1".', $key), $this->at($path, $key));
            }
        }
    }

    /**
     * Refuse an absent field
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function required(ValuesInterface $values, string $key, string $path): void
    {
        if (!$values->has($key)) {
            throw new InvalidTreeException(__('The field "%1" is required.', $key), $this->at($path, $key));
        }
    }

    /**
     * Refuse a field that is not a text of at most this many characters
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param int $maxLength
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function text(ValuesInterface $values, string $key, int $maxLength, string $path): void
    {
        if (!$values->has($key)) {
            return;
        }
        $this->assertText($this->raw($values, $key), $maxLength, $this->at($path, $key));
    }

    /**
     * Refuse a field that is not true or false
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function flag(ValuesInterface $values, string $key, string $path): void
    {
        if ($values->has($key) && !is_bool($this->raw($values, $key))) {
            throw new InvalidTreeException(__('The field "%1" is true or false.', $key), $this->at($path, $key));
        }
    }

    /**
     * Refuse a field that is not a whole number in a range, both ends included
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param int $min
     * @param int $max
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function number(ValuesInterface $values, string $key, int $min, int $max, string $path): void
    {
        if (!$values->has($key)) {
            return;
        }
        $this->assertNumber($this->raw($values, $key), $min, $max, $this->at($path, $key));
    }

    /**
     * Refuse a field that is not one of a list of texts
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param list<string> $allowed
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function oneOf(ValuesInterface $values, string $key, array $allowed, string $path): void
    {
        if ($values->has($key) && !in_array($this->raw($values, $key), $allowed, true)) {
            throw new InvalidTreeException(
                __('The field "%1" is one of: %2.', $key, implode(', ', $allowed)),
                $this->at($path, $key)
            );
        }
    }

    /**
     * Refuse a field that is not a title: a text per store view code, `*` for the default
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function titles(ValuesInterface $values, string $key, string $path): void
    {
        if (!$values->has($key)) {
            return;
        }
        $at = $this->at($path, $key);
        foreach ($this->namedObject($this->raw($values, $key), $at) as $code => $text) {
            if (!preg_match(self::TITLE_KEY, $code)) {
                throw new InvalidTreeException(
                    __('A title is typed for a store view code or "*".'),
                    $this->at($at, $code)
                );
            }
            $this->assertText($text, self::TITLE_LENGTH, $this->at($at, $code));
        }
    }

    /**
     * Refuse a field that is not a reference of one of these kinds, or that its kind refuses
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param list<string> $kinds the kinds of reference the field takes
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function reference(ValuesInterface $values, string $key, array $kinds, string $path): void
    {
        if (!$values->has($key)) {
            return;
        }
        $at = $this->at($path, $key);
        $reference = $this->namedObject($this->raw($values, $key), $at);
        $kind = $reference['k'] ?? null;
        if (!is_string($kind) || !in_array($kind, $kinds, true) || !$this->known->has($kind)) {
            throw new InvalidTreeException(
                __('The field "%1" refers to one of: %2.', $key, implode(', ', $kinds)),
                $this->at($at, 'k')
            );
        }
        $this->links->checkerOf($kind)->check($values->child($key), $at);
    }

    /**
     * Refuse a field that is not a list of screens a part is not shown on: breakpoint set → breakpoint → true
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function screens(ValuesInterface $values, string $key, string $path): void
    {
        $this->perScreen($values, $key, $path, function (mixed $value, string $at): void {
            if ($value !== true) {
                throw new InvalidTreeException(__('A screen a part is not shown on is marked true.'), $at);
            }
        });
    }

    /**
     * Refuse a field that is not a width per screen: breakpoint set → breakpoint → a width of twelve
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function widths(ValuesInterface $values, string $key, string $path): void
    {
        $this->perScreen($values, $key, $path, function (mixed $value, string $at): void {
            $this->assertNumber($value, self::MIN_WIDTH, self::MAX_WIDTH, $at);
        });
    }

    /**
     * Refuse a field that is not a display rule: nothing, or an expression over the visit facts
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    public function rule(ValuesInterface $values, string $key, string $path): void
    {
        $rule = $this->raw($values, $key);
        if ($rule === null) {
            return;
        }
        $at = $this->at($path, $key);
        if (!is_array($rule)) {
            throw new InvalidTreeException(__('A display rule is a group of conditions or nothing.'), $at);
        }
        $this->rules->storedForm($rule, $at);
    }

    /**
     * Walk a field keyed by breakpoint set, then by breakpoint
     *
     * @param ValuesInterface $values
     * @param string $key
     * @param string $path
     * @param callable(mixed,string):void $checkValue
     * @return void
     * @throws InvalidTreeException
     */
    private function perScreen(ValuesInterface $values, string $key, string $path, callable $checkValue): void
    {
        if (!$values->has($key)) {
            return;
        }
        $at = $this->at($path, $key);
        foreach ($this->namedObject($this->raw($values, $key), $at) as $set => $screens) {
            $atSet = $this->screenName($set, $at);
            foreach ($this->namedObject($screens, $atSet) as $screen => $value) {
                $checkValue($value, $this->screenName($screen, $atSet));
            }
        }
    }

    /**
     * The place of a breakpoint set or breakpoint, refused when the name is not one
     *
     * @param string $name
     * @param string $path
     * @return string
     * @throws InvalidTreeException
     */
    private function screenName(string $name, string $path): string
    {
        $at = $this->at($path, $name);
        if (!preg_match(self::SCREEN_NAME, $name)) {
            throw new InvalidTreeException(
                __('A breakpoint set or breakpoint is named with lower-case letters and digits, one letter at least.'),
                $at
            );
        }

        return $at;
    }

    /**
     * An object of the stored form, its fields by name
     *
     * @param mixed $value
     * @param string $path
     * @return array<string, mixed>
     * @throws InvalidTreeException when the value is not an object
     */
    private function namedObject(mixed $value, string $path): array
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            throw new InvalidTreeException(__('An object is expected here.'), $path);
        }
        $named = [];
        foreach ($value as $name => $field) {
            $named[(string)$name] = $field;
        }

        return $named;
    }

    /**
     * Refuse a value that is not a text of at most this many characters
     *
     * @param mixed $value
     * @param int $maxLength
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    private function assertText(mixed $value, int $maxLength, string $path): void
    {
        if (!is_string($value) || mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new InvalidTreeException(__('A text of at most %1 characters is expected here.', $maxLength), $path);
        }
    }

    /**
     * Refuse a value that is not a whole number in a range, both ends included
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @param string $path
     * @return void
     * @throws InvalidTreeException
     */
    private function assertNumber(mixed $value, int $min, int $max, string $path): void
    {
        if (!is_int($value) || $value < $min || $value > $max) {
            throw new InvalidTreeException(__('A whole number from %1 to %2 is expected here.', $min, $max), $path);
        }
    }

    /**
     * A field as it is stored
     *
     * @param ValuesInterface $values
     * @param string $key
     * @return mixed
     */
    private function raw(ValuesInterface $values, string $key): mixed
    {
        return $values->toArray()[$key] ?? null;
    }

    /**
     * The place of a name below a place
     *
     * @param string $path
     * @param string $key
     * @return string
     */
    private function at(string $path, string $key): string
    {
        return $path === '' ? $key : $path . '.' . $key;
    }
}
