<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Reference\KnownReferenceKindsInterface;
use Hryvinskyi\MegaMenu\Model\Reference\PortableReferencesInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Finds the references of a decoded tree and of a campaign's changes, wherever they stand
 *
 * Inside a field, an object whose `k` names a registered reference kind is a reference. A part's own `k`
 * names its structure even when it shares a code with a reference kind. This applies to the whole subtree
 * carried by an addition as well as the regular tree.
 *
 * Places are written the way the tree parser writes them: `kids[1].kids[0].link`, `[2].link`.
 */
class ReferenceWalk
{
    /**
     * The members of a part that are the document's structure, not the part's fields
     */
    public const PART_STRUCTURE = ['id', 'k', 'kids'];

    /**
     * The members of a change that name the operation and the part, not what it sets
     */
    public const CHANGE_STRUCTURE = ['op', 'id'];
    public const PART = 'part';

    private const KIDS = 'kids';

    /**
     * @param KnownReferenceKindsInterface $known
     * @param PortableReferencesInterface $kinds
     * @param ValuesReader $reader
     */
    public function __construct(
        private readonly KnownReferenceKindsInterface $known,
        private readonly PortableReferencesInterface $kinds,
        private readonly ValuesReader $reader
    ) {
    }

    /**
     * Whether a decoded value is a reference: an object whose `k` names a registered kind
     *
     * @param mixed $value
     * @return bool
     */
    public function isReference(mixed $value): bool
    {
        if (!is_array($value) || $value === [] || array_is_list($value)) {
            return false;
        }
        $kind = $value[ReferenceFields::KIND] ?? null;

        return is_string($kind) && $this->known->has($kind);
    }

    /**
     * A reference with only its texts and whole numbers, the members a kind reads
     *
     * @param array<array-key,mixed> $reference
     * @return array<string, string|int>
     */
    public function portable(array $reference): array
    {
        $portable = [];
        foreach ($reference as $key => $value) {
            if (is_string($key) && (is_string($value) || is_int($value))) {
                $portable[$key] = $value;
            }
        }

        return $portable;
    }

    /**
     * Replace every reference inside a value, wherever it stands
     *
     * @param mixed $value
     * @param string $path The place of the value
     * @param callable(array<array-key,mixed>,string):mixed $map Given a reference and its place, what stands there
     * @return mixed
     */
    public function map(mixed $value, string $path, callable $map): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if ($this->isReference($value)) {
            return $map($value, $path);
        }
        $list = array_is_list($value);
        $mapped = [];
        foreach ($value as $key => $member) {
            $mapped[$key] = $this->map($member, $list ? $this->index($path, (int)$key) : $this->at($path, $key), $map);
        }

        return $mapped;
    }

    /**
     * A stored tree with every reference in the form another shop reads
     *
     * @param array<array-key,mixed> $document A tree as the tree parser prints it, decoded
     * @return array<array-key, mixed>
     * @throws InvalidTreeException When a reference does not read, which a stored tree never has
     */
    public function exportTree(array $document): array
    {
        $kids = $document[self::KIDS] ?? [];
        $document[self::KIDS] = is_array($kids) ? $this->exportParts($kids, self::KIDS) : $kids;

        return $document;
    }

    /**
     * A campaign's stored changes with every reference in the form another shop reads
     *
     * @param array<array-key,mixed> $changes The changes as the tree parser prints them, decoded
     * @return list<mixed>
     * @throws InvalidTreeException When a reference does not read, which stored changes never have
     */
    public function exportChanges(array $changes): array
    {
        $exported = [];
        foreach (array_values($changes) as $index => $change) {
            if (!is_array($change)) {
                $exported[] = $change;
                continue;
            }
            $at = $this->index('', $index);
            $parts = $this->addedParts($change);
            $exported[] = $parts === []
                ? $this->exportFields($change, self::CHANGE_STRUCTURE, $at)
                : array_replace($change, $this->exportParts($parts, $at));
        }

        return $exported;
    }

    /**
     * The subtree of an addition, keyed by its member name so it travels like the indexed children of a tree.
     *
     * The change parser checks missing or malformed arguments.
     *
     * @param array<array-key,mixed> $change
     * @return array{part: array<array-key,mixed>}|array{}
     */
    public function addedParts(array $change): array
    {
        $part = $change[self::PART] ?? null;

        return ($change['op'] ?? null) === 'add' && is_array($part) ? [self::PART => $part] : [];
    }

    /**
     * The place of a child in a list or of the part carried by an addition
     *
     * @param string $path
     * @param int|string $key
     * @return string
     */
    public function partPath(string $path, int|string $key): string
    {
        return is_int($key) ? $this->index($path, $key) : $this->at($path, $key);
    }

    /**
     * The place of a member below a place
     *
     * @param string $path
     * @param int|string $key
     * @return string
     */
    public function at(string $path, int|string $key): string
    {
        $key = mb_substr((string)$key, 0, 64);

        return $path === '' ? $key : $path . '.' . $key;
    }

    /**
     * The place of an entry of a list
     *
     * @param string $path The place of the list
     * @param int $index
     * @return string
     */
    public function index(string $path, int $index): string
    {
        return sprintf('%s[%d]', $path, $index);
    }

    /**
     * Parts with everything inside them, their references exported
     *
     * @param array<array-key,mixed> $kids
     * @param string $path
     * @return array<array-key, mixed>
     * @throws InvalidTreeException
     */
    private function exportParts(array $kids, string $path): array
    {
        foreach ($kids as $index => $part) {
            if (!is_array($part)) {
                continue;
            }
            $at = $this->partPath($path, $index);
            $exported = $this->exportFields($part, self::PART_STRUCTURE, $at);
            $children = $part[self::KIDS] ?? null;
            if (is_array($children)) {
                $exported[self::KIDS] = $this->exportParts($children, $this->at($at, self::KIDS));
            }
            $kids[$index] = $exported;
        }

        return $kids;
    }

    /**
     * An object of the document with the references among its fields exported, its structure left as it is
     *
     * @param array<array-key,mixed> $object
     * @param list<string> $structure
     * @param string $path
     * @return array<array-key, mixed>
     * @throws InvalidTreeException
     */
    private function exportFields(array $object, array $structure, string $path): array
    {
        foreach ($object as $key => $value) {
            if (!in_array($key, $structure, true)) {
                $object[$key] = $this->map(
                    $value,
                    $this->at($path, $key),
                    fn (array $reference, string $at): array => $this->exported($reference, $at)
                );
            }
        }

        return $object;
    }

    /**
     * A reference in the form another shop reads, as its kind writes it
     *
     * @param array<array-key,mixed> $reference
     * @param string $path
     * @return array<string, string|int>
     * @throws InvalidTreeException
     */
    private function exported(array $reference, string $path): array
    {
        $kind = $this->kinds->portableOf((string)$this->portable($reference)[ReferenceFields::KIND]);

        return $kind->export($this->reader->read($reference, $path));
    }
}
