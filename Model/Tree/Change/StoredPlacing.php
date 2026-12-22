<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Change;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * Puts a part, in its stored form, under a holder of a tree, and reads the whole tree again
 *
 * Reading the tree again checks the part where it now stands as a stored menu is checked: its place among the
 * kinds, its depth, and identifiers used twice. The holder `''` is the top level of the menu; a position past the
 * end makes the part the last.
 */
class StoredPlacing
{
    private const TOP_LEVEL = '';
    private const ID = 'id';
    private const KIDS = 'kids';
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;

    /**
     * @param TreeParserInterface $parser
     */
    public function __construct(private readonly TreeParserInterface $parser)
    {
    }

    /**
     * Put a part that is not in the tree under a holder
     *
     * @param TreeInterface $tree
     * @param string $holderId
     * @param int $position
     * @param array<array-key, mixed> $part the part in its stored form, its identifier among its fields
     * @return TreeInterface
     * @throws InvalidTreeException When the holder is not in the tree, or the tree read again is refused
     */
    public function insert(TreeInterface $tree, string $holderId, int $position, array $part): TreeInterface
    {
        $document = $this->document($tree);

        return $this->read($this->placed($document, $holderId, $position, $part));
    }

    /**
     * Take a part of the tree from where it stands and put it under a holder
     *
     * @param TreeInterface $tree
     * @param string $partId
     * @param string $holderId
     * @param int $position
     * @return TreeInterface
     * @throws InvalidTreeException When the part or the holder is not in the tree, the holder stands inside the
     *     part, or the tree read again is refused
     */
    public function relocate(TreeInterface $tree, string $partId, string $holderId, int $position): TreeInterface
    {
        $document = $this->document($tree);
        $part = null;
        $document[self::KIDS] = $this->without($this->kids($document), $partId, $part);
        if ($part === null) {
            throw new InvalidTreeException(__('The part "%1" is not in the menu.', $partId), '');
        }

        return $this->read($this->placed($document, $holderId, $position, $part));
    }

    /**
     * The document with the part placed under its holder
     *
     * @param array<array-key, mixed> $document
     * @param string $holderId
     * @param int $position
     * @param array<array-key, mixed> $part
     * @return array<array-key, mixed>
     * @throws InvalidTreeException
     */
    private function placed(array $document, string $holderId, int $position, array $part): array
    {
        $found = $holderId === self::TOP_LEVEL;
        $document[self::KIDS] = $found
            ? $this->spliced($this->kids($document), $position, $part)
            : $this->into($this->kids($document), $holderId, $position, $part, $found);
        if (!$found) {
            throw new InvalidTreeException(__('The part "%1" is not in the menu.', $holderId), '');
        }

        return $document;
    }

    /**
     * Parts with the part placed among the children of the holder, wherever it stands below them
     *
     * @param list<mixed> $parts
     * @param string $holderId
     * @param int $position
     * @param array<array-key, mixed> $part
     * @param bool $found Set once the holder is found
     * @return list<mixed>
     */
    private function into(array $parts, string $holderId, int $position, array $part, bool &$found): array
    {
        $placed = [];
        foreach ($parts as $entry) {
            if (!$found && is_array($entry)) {
                $holds = ($entry[self::ID] ?? null) === $holderId;
                $entry[self::KIDS] = $holds
                    ? $this->spliced($this->kids($entry), $position, $part)
                    : $this->into($this->kids($entry), $holderId, $position, $part, $found);
                $found = $found || $holds;
            }
            $placed[] = $entry;
        }

        return $placed;
    }

    /**
     * Parts without the part, wherever it stands below them
     *
     * @param list<mixed> $parts
     * @param string $partId
     * @param array<array-key, mixed>|null $taken Set to the part taken out
     * @return list<mixed>
     */
    private function without(array $parts, string $partId, ?array &$taken): array
    {
        $kept = [];
        foreach ($parts as $entry) {
            if (is_array($entry) && ($entry[self::ID] ?? null) === $partId) {
                $taken = $entry;
                continue;
            }
            if (is_array($entry) && $taken === null) {
                $entry[self::KIDS] = $this->without($this->kids($entry), $partId, $taken);
            }
            $kept[] = $entry;
        }

        return $kept;
    }

    /**
     * A list with an entry put at a position, or last when the position is past its end
     *
     * @param list<mixed> $parts
     * @param int $position
     * @param array<array-key, mixed> $part
     * @return list<mixed>
     */
    private function spliced(array $parts, int $position, array $part): array
    {
        array_splice($parts, min($position, count($parts)), 0, [$part]);

        return $parts;
    }

    /**
     * The children an entry of the document lists
     *
     * @param array<array-key, mixed> $entry
     * @return list<mixed>
     */
    private function kids(array $entry): array
    {
        $kids = $entry[self::KIDS] ?? [];

        return is_array($kids) ? array_values($kids) : [];
    }

    /**
     * The tree in its stored form, decoded
     *
     * @param TreeInterface $tree
     * @return array<array-key, mixed>
     * @throws InvalidTreeException
     */
    private function document(TreeInterface $tree): array
    {
        try {
            $document = json_decode($this->parser->print($tree), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidTreeException(__('The document is not valid JSON.'), '', $e);
        }

        return is_array($document) ? $document : [];
    }

    /**
     * A decoded document read as a tree
     *
     * @param array<array-key, mixed> $document
     * @return TreeInterface
     * @throws InvalidTreeException
     */
    private function read(array $document): TreeInterface
    {
        try {
            return $this->parser->parse(json_encode($document, self::JSON_FLAGS));
        } catch (\JsonException $e) {
            throw new InvalidTreeException(__('The document is not valid JSON.'), '', $e);
        }
    }
}
