<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * The fields of one part, or of one object nested in a part, immutable
 *
 * A new instance holds no field. Its fields arrive through withFields(), which answers a copy: the container's
 * object factory reads an array argument as wiring and turns a nested `instance` or `argument` key into an object
 * or a configured value, so data a person typed never travels to the constructor as an array.
 */
class Values implements ValuesInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $fields = [];

    /**
     * @var array<string, ValuesInterface>
     */
    private array $objects = [];

    /**
     * @var array<string, list<ValuesInterface>>
     */
    private array $lists = [];

    /**
     * What an absent nested object reads as; null for the values that hold nothing, which answer themselves
     *
     * @var ValuesInterface|null
     */
    private ?ValuesInterface $empty = null;

    /**
     * A copy holding these fields
     *
     * @param array<string,mixed> $fields the fields as stored
     * @param array<string,ValuesInterface> $objects the nested objects among them, read as values
     * @param array<string,list<ValuesInterface>> $lists the lists of objects among them, each object read as values
     * @param ValuesInterface $empty what an absent nested object reads as
     * @return self
     */
    public function withFields(array $fields, array $objects, array $lists, ValuesInterface $empty): self
    {
        $copy = clone $this;
        $copy->fields = $fields;
        $copy->objects = $objects;
        $copy->lists = $lists;
        $copy->empty = $empty;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->fields);
    }

    /**
     * @inheritDoc
     */
    public function text(string $key, string $default = ''): string
    {
        $value = $this->fields[$key] ?? null;

        return is_string($value) ? $value : $default;
    }

    /**
     * @inheritDoc
     */
    public function number(string $key, int $default = 0): int
    {
        $value = $this->fields[$key] ?? null;

        return is_int($value) ? $value : $default;
    }

    /**
     * @inheritDoc
     */
    public function flag(string $key, bool $default = false): bool
    {
        $value = $this->fields[$key] ?? null;

        return is_bool($value) ? $value : $default;
    }

    /**
     * @inheritDoc
     */
    public function child(string $key): ValuesInterface
    {
        return $this->objects[$key] ?? $this->empty ?? $this;
    }

    /**
     * @inheritDoc
     */
    public function children(string $key): array
    {
        return $this->lists[$key] ?? [];
    }

    /**
     * @inheritDoc
     */
    public function texts(string $key): array
    {
        $value = $this->fields[$key] ?? null;
        if (!is_array($value)) {
            return [];
        }
        $texts = [];
        foreach ($value as $name => $text) {
            if (is_string($text)) {
                $texts[(string)$name] = $text;
            }
        }

        return $texts;
    }

    /**
     * @inheritDoc
     */
    public function keys(): array
    {
        return array_keys($this->fields);
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return $this->fields;
    }
}
