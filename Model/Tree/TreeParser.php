<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenu\Model\Tree\Change\ChangeOperations;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * Reads the stored form of a menu's tree strictly, and writes it back in one fixed form
 *
 * The document is `{"v": 1, "kids": [...]}`: each part has an identifier `id` (letters, digits, `_` and `-`, at most
 * 40, unique in the document), a kind `k`, its own fields and, for a part that holds others, `kids`. The kind of the
 * part above decides where a part stands; the part's own kind decides whether it may stand there and checks its
 * fields. The text is decoded whole, with a depth limit, before any part is read; it holds at most 2000 parts in at
 * most 2 MB. Every fault is refused with its place in the document, such as `kids[1].kids[0].w`.
 *
 * A part's own design, `ds`, is checked apart from the fields its kind checks, against the design fields the kind
 * describes, and is written as the last of its fields.
 *
 * Writing puts the identifier and the kind first, then the fields in the order the kind writes them, the children
 * last, with slashes and characters beyond ASCII as they are, so a document read and written again comes back as it
 * was written. A campaign's changes are a list of `{"op": <operation>, "id": <part>, ...arguments}`.
 */
class TreeParser implements TreeParserInterface
{
    private const VERSION = 1;
    private const MAX_DEPTH = 32;
    private const MAX_PARTS = 2000;
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const ID = '/^[A-Za-z0-9_-]{1,40}$/D';
    private const DOCUMENT_FIELDS = ['v', 'kids'];
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS
        | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR;

    /**
     * @param PartKinds $kinds
     * @param PartFields $fields
     * @param ValuesReader $reader
     * @param ChangeOperations $operations
     * @param TreePartsFactoryInterface $partFactory
     * @param TreeChangeFactoryInterface $changeFactory
     * @param PartDesigns $designs
     */
    public function __construct(
        private readonly PartKinds $kinds,
        private readonly PartFields $fields,
        private readonly ValuesReader $reader,
        private readonly ChangeOperations $operations,
        private readonly TreePartsFactoryInterface $partFactory,
        private readonly TreeChangeFactoryInterface $changeFactory,
        private readonly PartDesigns $designs
    ) {
    }

    /**
     * @inheritDoc
     */
    public function parse(string $json): TreeInterface
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw new InvalidTreeException(__('The menu is larger than %1 bytes.', self::MAX_BYTES), '');
        }
        $document = $this->decode($json);
        if (!$this->isObject($document)) {
            throw new InvalidTreeException(__('The menu is not an object.'), '');
        }
        foreach (array_keys($document) as $key) {
            if (!in_array($key, self::DOCUMENT_FIELDS, true)) {
                throw new InvalidTreeException(__('The menu has no field "%1".', $key), (string)$key);
            }
        }
        $version = $document['v'] ?? null;
        if (!is_int($version) || $version < 1) {
            throw new InvalidTreeException(__('The menu names no version of its form.'), 'v');
        }
        if ($version > self::VERSION) {
            throw new InvalidTreeException(__('The menu was written by a newer version of the module.'), 'v');
        }
        $kids = $document['kids'] ?? [];
        if (!is_array($kids) || !array_is_list($kids)) {
            throw new InvalidTreeException(__('The menu lists its parts.'), 'kids');
        }
        $seen = [];
        $count = 0;

        return $this->partFactory->tree($this->parts($kids, Place::TopLevel, 0, 'kids', $seen, $count));
    }

    /**
     * @inheritDoc
     */
    public function print(TreeInterface $tree): string
    {
        return json_encode(['v' => self::VERSION, 'kids' => $this->printParts($tree->getParts())], self::JSON_FLAGS);
    }

    /**
     * @inheritDoc
     */
    public function parseChanges(string $json): array
    {
        $decoded = $this->decode($json);
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new InvalidTreeException(__('The changes are not a list.'), '');
        }
        $changes = [];
        foreach ($decoded as $index => $entry) {
            $path = sprintf('[%d]', $index);
            if (!$this->isObject($entry)) {
                throw new InvalidTreeException(__('A change is an object.'), $path);
            }
            $operation = $entry['op'] ?? null;
            if (!is_string($operation) || !$this->operations->has($operation)) {
                throw new InvalidTreeException(__('A change names no operation the menu knows.'), $path . '.op');
            }
            $partId = $entry['id'] ?? null;
            if (!is_string($partId) || $partId === '') {
                throw new InvalidTreeException(__('A change names no part.'), $path . '.id');
            }
            unset($entry['op'], $entry['id']);
            $arguments = $this->reader->read($entry, $path);
            $this->operations->get($operation)->checkArguments($arguments, $path);
            $changes[] = $this->changeFactory->change($operation, $partId, $arguments);
        }

        return $changes;
    }

    /**
     * @inheritDoc
     */
    public function printChanges(array $changes): string
    {
        $printed = [];
        foreach ($changes as $change) {
            $printed[] = ['op' => $change->getOperation(), 'id' => $change->getPartId()]
                + $change->getValues()->toArray();
        }

        return json_encode($printed, self::JSON_FLAGS);
    }

    /**
     * Read the parts of one list
     *
     * @param list<mixed> $entries
     * @param Place $place where the parts stand
     * @param int $depth how many parts stand above them
     * @param string $path the place of the list in the document
     * @param array<string,true> $seen the identifiers read so far
     * @param int $count how many parts were read so far
     * @return list<PartInterface>
     * @throws InvalidTreeException
     */
    private function parts(array $entries, Place $place, int $depth, string $path, array &$seen, int &$count): array
    {
        $parts = [];
        foreach ($entries as $index => $entry) {
            $parts[] = $this->part($entry, $place, $depth, sprintf('%s[%d]', $path, $index), $seen, $count);
        }

        return $parts;
    }

    /**
     * Read one part and everything inside it
     *
     * @param mixed $entry
     * @param Place $place
     * @param int $depth
     * @param string $path
     * @param array<string,true> $seen
     * @param int $count
     * @return PartInterface
     * @throws InvalidTreeException
     */
    private function part(
        mixed $entry,
        Place $place,
        int $depth,
        string $path,
        array &$seen,
        int &$count
    ): PartInterface {
        if (!$this->isObject($entry)) {
            throw new InvalidTreeException(__('A part is an object.'), $path);
        }
        if (++$count > self::MAX_PARTS) {
            throw new InvalidTreeException(__('A menu holds at most %1 parts.', self::MAX_PARTS), $path);
        }
        $id = $this->identifier($entry, $path, $seen);
        $code = $entry['k'] ?? null;
        if (!is_string($code)) {
            throw new InvalidTreeException(__('A part names its kind.'), $path . '.k');
        }
        $kind = $this->kinds->of($code)
            ?? throw new InvalidTreeException(__('No kind of part is registered as "%1".', $code), $path . '.k');
        $kids = $entry['kids'] ?? [];
        $design = $entry[PartDesigns::FIELD] ?? null;
        unset($entry['id'], $entry['k'], $entry['kids'], $entry[PartDesigns::FIELD]);
        $values = $this->fields->read($entry, $kind, $path);
        $kind->checkPlace($values, $place, $depth, $path);
        if (!is_array($kids) || !array_is_list($kids)) {
            throw new InvalidTreeException(__('A part lists its children.'), $path . '.kids');
        }
        $childPlace = $kind->placeOfChildren($values);
        if ($childPlace === null && $kids !== []) {
            throw new InvalidTreeException(__('A part of the kind "%1" holds no parts.', $code), $path . '.kids');
        }
        $children = $childPlace === null
            ? []
            : $this->parts($kids, $childPlace, $depth + 1, $path . '.kids', $seen, $count);
        $part = $this->partFactory->part($id, $code, $values, $children);
        $kind->check($part, $path);

        return $this->designs->withDesign($part, $design, $place, $path);
    }

    /**
     * The identifier of a part, refused when it is not one or was used before
     *
     * @param array<array-key,mixed> $entry
     * @param string $path
     * @param array<string,true> $seen
     * @return string
     * @throws InvalidTreeException
     */
    private function identifier(array $entry, string $path, array &$seen): string
    {
        $id = $entry['id'] ?? null;
        if (!is_string($id) || !preg_match(self::ID, $id)) {
            throw new InvalidTreeException(
                __('A part is identified by 1 to 40 letters, digits, "_" or "-".'),
                $path . '.id'
            );
        }
        if (isset($seen[$id])) {
            throw new InvalidTreeException(__('The identifier "%1" is used twice.', $id), $path . '.id');
        }
        $seen[$id] = true;

        return $id;
    }

    /**
     * Parts in their stored form
     *
     * @param list<PartInterface> $parts
     * @return list<array<string, mixed>>
     */
    private function printParts(array $parts): array
    {
        return array_map(fn (PartInterface $part): array => $this->printPart($part), $parts);
    }

    /**
     * A part in its stored form: identifier, kind, own fields, children
     *
     * @param PartInterface $part
     * @return array<string, mixed>
     */
    private function printPart(PartInterface $part): array
    {
        $printed = ['id' => $part->getId(), 'k' => $part->getKind()] + $part->getValues()->toArray();
        $children = $part->getChildren();
        if ($children !== [] || $this->kinds->of($part->getKind())?->holdsParts($part->getValues()) === true) {
            $printed['kids'] = $this->printParts($children);
        }

        return $printed;
    }

    /**
     * A stored text decoded whole, refused when it is not JSON or nests deeper than the limit
     *
     * @param string $json
     * @return mixed
     * @throws InvalidTreeException
     */
    private function decode(string $json): mixed
    {
        try {
            return json_decode($json, true, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidTreeException(
                $e->getCode() === JSON_ERROR_DEPTH
                    ? __('The document nests deeper than %1 levels.', self::MAX_DEPTH)
                    : __('The document is not valid JSON.'),
                '',
                $e
            );
        }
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
