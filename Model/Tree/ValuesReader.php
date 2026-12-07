<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Reads decoded fields into values, with every nested object, and every list of objects, read as values too
 *
 * An object of the stored form names its fields; one whose field is named by a number is refused.
 */
class ValuesReader
{
    /**
     * @param TreeValuesFactoryInterface $factory
     */
    public function __construct(private readonly TreeValuesFactoryInterface $factory)
    {
    }

    /**
     * Read the fields of an object
     *
     * @param array<array-key,mixed> $decoded
     * @param string $path the place of the object in the document
     * @return ValuesInterface
     * @throws InvalidTreeException when a field is named by a number
     */
    public function read(array $decoded, string $path): ValuesInterface
    {
        return $this->object($decoded, $path, $this->factory->emptyValues());
    }

    /**
     * An object and everything in it
     *
     * @param array<array-key,mixed> $decoded
     * @param string $path
     * @param ValuesInterface $empty
     * @return ValuesInterface
     * @throws InvalidTreeException
     */
    private function object(array $decoded, string $path, ValuesInterface $empty): ValuesInterface
    {
        $fields = [];
        $objects = [];
        $lists = [];
        foreach ($decoded as $key => $value) {
            $at = $this->at($path, (string)$key);
            if (!is_string($key)) {
                throw new InvalidTreeException(__('A field is named by a number.'), $at);
            }
            $fields[$key] = $value;
            if (!is_array($value)) {
                continue;
            }
            if ($value === [] || !array_is_list($value)) {
                $objects[$key] = $this->object($value, $at, $empty);
                continue;
            }
            $list = $this->listOfObjects($value, $at, $empty);
            if ($list !== null) {
                $lists[$key] = $list;
            }
        }

        return $this->factory->values($fields, $objects, $lists, $empty);
    }

    /**
     * A list whose every entry is an object, each read as values; null for any other list
     *
     * @param list<mixed> $entries
     * @param string $path
     * @param ValuesInterface $empty
     * @return list<ValuesInterface>|null
     * @throws InvalidTreeException
     */
    private function listOfObjects(array $entries, string $path, ValuesInterface $empty): ?array
    {
        $read = [];
        foreach ($entries as $index => $entry) {
            if (!is_array($entry) || ($entry !== [] && array_is_list($entry))) {
                return null;
            }
            $read[] = $this->object($entry, sprintf('%s[%d]', $path, $index), $empty);
        }

        return $read;
    }

    /**
     * The place of a field below a place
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
