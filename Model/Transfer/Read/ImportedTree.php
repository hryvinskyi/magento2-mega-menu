<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\NoLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat as F;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidExportException;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * Builds this shop's tree and changes of a menu of an export file, with what stands in place of each reference
 *
 * Where nothing stands in place of a reference, the reference is left out: a block keeps itself, the reference
 * becoming "no link", when its kind lists the field among the references it works without; any other part that
 * holds the reference goes with everything inside it (an item with its submenu, a link, a block); a campaign's
 * change loses the field, and goes when it has nothing left to set.
 *
 * What is built is parsed by the tree parser before anyone stores it. A reference a choice put in place (an address
 * kept for a missing link) may not suit its field: when the parser refuses a part that holds one, that reference is
 * left out instead and the tree is built again, so every stored tree is one the parser accepted and a choice never
 * makes a file unreadable. The tree is built again so only a few times: past that, every address still kept in it is
 * left out in one go, so a file cannot make the shop parse a tree once for each of its links. Any other refusal is
 * the file's fault and names its place in the file. A campaign's changes are parsed once: a change is not checked
 * against the part it sets until it is applied, and one that does not suit the part is passed over then.
 *
 * What is built tells the places in the file of the references that stand in it: those a part kept, in parts that
 * stayed, and those a change kept, in fields that stayed. A reference that became "no link" stands nowhere.
 */
class ImportedTree
{
    private const PART_KIND = 'k';

    /**
     * @param ReferenceWalk $walk
     * @param BlockKinds $blocks
     * @param TreeParserInterface $parser
     */
    public function __construct(
        private readonly ReferenceWalk $walk,
        private readonly BlockKinds $blocks,
        private readonly TreeParserInterface $parser
    ) {
    }

    /**
     * Build and parse the tree of a menu
     *
     * @param array<array-key,mixed> $document The menu's regular tree as the file has it
     * @param string $path The place of the tree in the file
     * @param array<string,array<string,string|int>|null> $references By place in the file: what stands in place
     *     of the reference there; null leaves it out
     * @param array<string,true> $chosen The places whose reference a choice put in place
     * @return array{tree: TreeInterface, kept: list<string>, placed: list<string>} The tree; the places of the
     *     references a choice put in place that it holds; the places of every reference that stands in it
     * @throws InvalidExportException
     */
    public function tree(array $document, string $path, array $references, array $chosen): array
    {
        for ($round = 0;; $round++) {
            if ($round === F::MAX_KEEP_ROUNDS) {
                $references = array_replace($references, array_fill_keys(array_keys($chosen), null));
                $chosen = [];
            }
            $built = $this->build($document, $path, $references, $chosen);
            try {
                return [
                    'tree' => $this->parser->parse($this->json($built['document'], $path)),
                    'kept' => array_column($built['kept'], 'source'),
                    'placed' => $built['placed'],
                ];
            } catch (InvalidTreeException $fault) {
                $source = $this->culprit($fault->getPath(), $built['kept']);
                if ($source === null) {
                    throw new InvalidExportException(
                        __('A menu of the file does not read as a menu of this shop.'),
                        $this->inFile($fault->getPath(), $path, $built['parts']),
                        $fault
                    );
                }
                $references[$source] = null;
                unset($chosen[$source]);
            }
        }
    }

    /**
     * Build and parse the changes of a campaign
     *
     * @param list<mixed> $changes The changes as the file has them
     * @param string $path The place of the changes in the file
     * @param array<string,array<string,string|int>|null> $references
     * @param array<string,true> $chosen
     * @return array{changes: list<ChangeInterface>, kept: list<string>, placed: list<string>}
     * @throws InvalidExportException
     */
    public function changes(array $changes, string $path, array $references, array $chosen): array
    {
        $built = $this->buildChanges($changes, $path, $references, $chosen);
        try {
            return [
                'changes' => $this->parser->parseChanges($this->json($built['changes'], $path)),
                'kept' => $built['kept'],
                'placed' => $built['placed'],
            ];
        } catch (InvalidTreeException $fault) {
            throw new InvalidExportException(
                __('A campaign of the file has changes that do not read.'),
                $this->changeInFile($fault->getPath(), $path, $built['sources']),
                $fault
            );
        }
    }

    /**
     * This shop's form of a campaign's changes, with the places they came from
     *
     * @param list<mixed> $changes
     * @param string $path
     * @param array<string,array<string,string|int>|null> $references
     * @param array<string,true> $chosen
     * @return array{changes: list<mixed>, sources: list<int>, kept: list<string>, placed: list<string>} The changes
     *     built; the place in the file of each; the places of the references a choice put in place that they hold;
     *     the places of every reference that stands in them
     */
    private function buildChanges(array $changes, string $path, array $references, array $chosen): array
    {
        $built = [];
        $sources = [];
        $kept = [];
        $placed = [];
        foreach ($changes as $index => $change) {
            $at = $this->walk->index($path, $index);
            if (!is_array($change)) {
                $built[] = $change;
                $sources[] = $index;
                continue;
            }
            $lost = false;
            $fields = 0;
            $out = [];
            foreach ($change as $key => $value) {
                if (in_array($key, ReferenceWalk::CHANGE_STRUCTURE, true)) {
                    $out[$key] = $value;
                    continue;
                }
                $leftOut = false;
                $standing = [];
                $value = $this->walk->map(
                    $value,
                    $this->walk->at($at, $key),
                    function (
                        array $reference,
                        string $source
                    ) use (
                        $references,
                        $chosen,
                        &$leftOut,
                        &$kept,
                        &$standing
                    ): mixed {
                        if (!array_key_exists($source, $references)) {
                            $standing[] = $source;

                            return $reference;
                        }
                        $leftOut = $leftOut || $references[$source] === null;
                        if ($references[$source] !== null) {
                            $standing[] = $source;
                            if (isset($chosen[$source])) {
                                $kept[] = $source;
                            }
                        }

                        return $references[$source];
                    }
                );
                if ($leftOut) {
                    $lost = true;
                    continue;
                }
                array_push($placed, ...$standing);
                $out[$key] = $value;
                $fields++;
            }
            if ($lost && $fields === 0) {
                continue;
            }
            $built[] = $out;
            $sources[] = $index;
        }

        return ['changes' => $built, 'sources' => $sources, 'kept' => $kept, 'placed' => $placed];
    }

    /**
     * This shop's form of a tree, with the places it came from
     *
     * @param array<array-key,mixed> $document
     * @param string $path
     * @param array<string,array<string,string|int>|null> $references
     * @param array<string,true> $chosen
     * @return array{document: array<array-key, mixed>, kept: list<array{part: string, reference: string,
     *     source: string}>, parts: array<string, string>, placed: list<string>}
     */
    private function build(array $document, string $path, array $references, array $chosen): array
    {
        $kept = [];
        $parts = [];
        $placed = [];
        $kids = $document[F::KIDS] ?? [];
        if (is_array($kids)) {
            $document[F::KIDS] = $this->parts(
                $kids,
                $this->walk->at($path, F::KIDS),
                F::KIDS,
                $references,
                $chosen,
                $kept,
                $parts,
                $placed
            );
        }

        return ['document' => $document, 'kept' => $kept, 'parts' => $parts, 'placed' => $placed];
    }

    /**
     * Parts in this shop's form; a part whose reference is left out, and that cannot do without it, is not there
     *
     * @param array<array-key,mixed> $kids
     * @param string $source The place of the parts in the file
     * @param string $place The place of the parts in the tree built
     * @param array<string,array<string,string|int>|null> $references
     * @param array<string,true> $chosen
     * @param list<array{part:string,reference:string,source:string}> $kept
     * @param array<string,string> $parts The place of each part built → its place in the file
     * @param list<string> $placed The places in the file of the references that stand in the parts built
     * @return list<mixed>
     */
    private function parts(
        array $kids,
        string $source,
        string $place,
        array $references,
        array $chosen,
        array &$kept,
        array &$parts,
        array &$placed
    ): array {
        $built = [];
        foreach ($kids as $index => $part) {
            $from = $this->walk->index($source, (int)$index);
            $at = $this->walk->index($place, count($built));
            if (!is_array($part)) {
                $built[] = $part;
                $parts[$at] = $from;
                continue;
            }
            $optional = $this->optionalReferencesOf($part);
            $removed = false;
            $keptHere = [];
            $placedHere = [];
            foreach ($part as $key => $value) {
                if (in_array($key, ReferenceWalk::PART_STRUCTURE, true)) {
                    continue;
                }
                $part[$key] = $this->walk->map(
                    $value,
                    $this->walk->at($from, $key),
                    function (
                        array $reference,
                        string $origin
                    ) use (
                        $references,
                        $chosen,
                        $optional,
                        $key,
                        $from,
                        $at,
                        &$removed,
                        &$keptHere,
                        &$placedHere
                    ): mixed {
                        if (!array_key_exists($origin, $references)) {
                            $placedHere[] = $origin;

                            return $reference;
                        }
                        $standing = $references[$origin];
                        if ($standing !== null) {
                            $placedHere[] = $origin;
                            if (isset($chosen[$origin])) {
                                $keptHere[] = [
                                    'part' => $at,
                                    'reference' => $at . substr($origin, strlen($from)),
                                    'source' => $origin,
                                ];
                            }

                            return $standing;
                        }
                        if (in_array($key, $optional, true)) {
                            return [ReferenceFields::KIND => NoLinkKind::CODE];
                        }
                        $removed = true;

                        return $reference;
                    }
                );
            }
            if ($removed) {
                continue;
            }
            array_push($placed, ...$placedHere);
            $children = $part[F::KIDS] ?? null;
            if (is_array($children)) {
                $part[F::KIDS] = $this->parts(
                    $children,
                    $this->walk->at($from, F::KIDS),
                    $this->walk->at($at, F::KIDS),
                    $references,
                    $chosen,
                    $kept,
                    $parts,
                    $placed
                );
            }
            array_push($kept, ...$keptHere);
            $parts[$at] = $from;
            $built[] = $part;
        }

        return $built;
    }

    /**
     * The reference fields a part keeps itself without: those its kind of block declares, none for any other part
     *
     * @param array<array-key,mixed> $part
     * @return list<string>
     */
    private function optionalReferencesOf(array $part): array
    {
        $kind = $part[self::PART_KIND] ?? null;

        return is_string($kind) && $this->blocks->has($kind) ? $this->blocks->get($kind)->getOptionalReferences() : [];
    }

    /**
     * The place in the file of the reference a choice put in place that a refusal falls on
     *
     * The reference whose own place holds the fault, otherwise one of the innermost part that holds the fault.
     *
     * @param string $fault The place of the fault in the tree built
     * @param list<array{part:string,reference:string,source:string}> $kept
     * @return string|null Null when the fault is not in a part that holds one
     */
    private function culprit(string $fault, array $kept): ?string
    {
        $best = null;
        foreach ($kept as $reference) {
            if ($this->holds($reference['reference'], $fault)) {
                return $reference['source'];
            }
            if ($this->holds($reference['part'], $fault)
                && ($best === null || strlen($reference['part']) > strlen($best['part']))
            ) {
                $best = $reference;
            }
        }

        return $best === null ? null : $best['source'];
    }

    /**
     * The place in the file of a fault in the tree built
     *
     * @param string $fault
     * @param string $path The place of the tree in the file
     * @param array<string,string> $parts The place of each part built → its place in the file
     * @return string
     */
    private function inFile(string $fault, string $path, array $parts): string
    {
        $longest = '';
        foreach (array_keys($parts) as $place) {
            if ($this->holds($place, $fault) && strlen($place) > strlen($longest)) {
                $longest = $place;
            }
        }
        if ($longest === '') {
            return $fault === '' ? $path : $path . '.' . $fault;
        }

        return $parts[$longest] . substr($fault, strlen($longest));
    }

    /**
     * The place in the file of a fault in the changes built, such as `[1].to`
     *
     * @param string $fault
     * @param string $path The place of the changes in the file
     * @param list<int> $sources The place in the file of each change built
     * @return string
     */
    private function changeInFile(string $fault, string $path, array $sources): string
    {
        if (preg_match('/^\[(\d+)\](.*)$/s', $fault, $match) === 1 && isset($sources[(int)$match[1]])) {
            return $this->walk->index($path, $sources[(int)$match[1]]) . $match[2];
        }

        return $path;
    }

    /**
     * Whether a place is, or holds, another
     *
     * @param string $outer
     * @param string $inner
     * @return bool
     */
    private function holds(string $outer, string $inner): bool
    {
        return $inner === $outer || str_starts_with($inner, $outer . '.') || str_starts_with($inner, $outer . '[');
    }

    /**
     * The text of what was built, for the parser
     *
     * @param array<array-key,mixed> $built
     * @param string $path
     * @return string
     * @throws InvalidExportException
     */
    private function json(array $built, string $path): string
    {
        try {
            return json_encode($built, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new InvalidExportException(__('A menu of the file does not read as a menu of this shop.'), $path, $e);
        }
    }
}
