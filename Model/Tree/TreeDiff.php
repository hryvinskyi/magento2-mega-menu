<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\DifferenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeDiffInterface;

/**
 * Counts what a person changed between two trees, part by part, by the parts' identifiers
 *
 * - Added: in the second tree only; a part added with everything inside it is one entry.
 * - Removed: in the first tree only; likewise one entry with everything inside it.
 * - Moved: its holder changed; or, among the parts that stayed under the same holder, it is not in the longest run
 *   that kept its order — moving one item past four others is one move, not five.
 * - Changed: its kind or its own fields differ; the order of the names inside a field does not count.
 *
 * A part that moved and changed is in both lists. Added parts, moved and changed ones are listed in the order of the
 * second tree, removed ones in the order of the first.
 */
class TreeDiff implements TreeDiffInterface
{
    private const TOP_LEVEL = '';

    /**
     * @param TreeDifferenceFactoryInterface $factory
     */
    public function __construct(private readonly TreeDifferenceFactoryInterface $factory)
    {
    }

    /**
     * @inheritDoc
     */
    public function between(TreeInterface $from, TreeInterface $to): DifferenceInterface
    {
        $before = $this->index($from->getParts(), self::TOP_LEVEL);
        $after = $this->index($to->getParts(), self::TOP_LEVEL);

        return $this->factory->difference(
            $this->arrived($after, $before),
            $this->arrived($before, $after),
            $this->moved($before, $after),
            $this->changed($before, $after)
        );
    }

    /**
     * The parts of one tree that the other lacks, each counted once with everything inside it
     *
     * @param array<string,array{holder:string,position:int,part:PartInterface}> $tree
     * @param array<string,array{holder:string,position:int,part:PartInterface}> $other
     * @return list<string>
     */
    private function arrived(array $tree, array $other): array
    {
        $ids = [];
        foreach ($tree as $id => $entry) {
            $holder = $entry['holder'];
            if (!isset($other[$id]) && ($holder === self::TOP_LEVEL || isset($other[$holder]))) {
                $ids[] = (string)$id;
            }
        }

        return $ids;
    }

    /**
     * The parts in both trees whose holder changed, or that left the longest run of their siblings kept in order
     *
     * @param array<string,array{holder:string,position:int,part:PartInterface}> $before
     * @param array<string,array{holder:string,position:int,part:PartInterface}> $after
     * @return list<string>
     */
    private function moved(array $before, array $after): array
    {
        $moved = [];
        $stayed = [];
        foreach ($after as $id => $entry) {
            $id = (string)$id;
            if (!isset($before[$id])) {
                continue;
            }
            if ($before[$id]['holder'] !== $entry['holder']) {
                $moved[$id] = true;
                continue;
            }
            $stayed[$entry['holder']][] = ['id' => $id, 'position' => $before[$id]['position']];
        }
        foreach ($stayed as $siblings) {
            $kept = $this->keptInOrder(array_column($siblings, 'position'));
            foreach ($siblings as $index => $sibling) {
                if (!isset($kept[$index])) {
                    $moved[$sibling['id']] = true;
                }
            }
        }

        return array_values(array_filter(
            array_map('strval', array_keys($after)),
            static fn (string $id): bool => isset($moved[$id])
        ));
    }

    /**
     * The indexes of the longest run of positions that keeps its order: the siblings that did not move
     *
     * @param list<int> $positions each sibling's position before, in the order the siblings stand after
     * @return array<int, true>
     */
    private function keptInOrder(array $positions): array
    {
        $ends = [];
        $previous = [];
        foreach ($positions as $index => $position) {
            $low = 0;
            $high = count($ends);
            while ($low < $high) {
                $middle = intdiv($low + $high, 2);
                if ($positions[$ends[$middle]] < $position) {
                    $low = $middle + 1;
                    continue;
                }
                $high = $middle;
            }
            $previous[$index] = $low > 0 ? $ends[$low - 1] : -1;
            $ends[$low] = $index;
        }
        $kept = [];
        $index = $ends === [] ? -1 : $ends[count($ends) - 1];
        while ($index >= 0) {
            $kept[$index] = true;
            $index = $previous[$index];
        }

        return $kept;
    }

    /**
     * The parts in both trees whose kind or own fields differ
     *
     * @param array<string,array{holder:string,position:int,part:PartInterface}> $before
     * @param array<string,array{holder:string,position:int,part:PartInterface}> $after
     * @return list<string>
     */
    private function changed(array $before, array $after): array
    {
        $ids = [];
        foreach ($after as $id => $entry) {
            if (!isset($before[$id])) {
                continue;
            }
            $was = $before[$id]['part'];
            $is = $entry['part'];
            if ($was->getKind() !== $is->getKind()
                || $this->canonical($was->getValues()->toArray()) !== $this->canonical($is->getValues()->toArray())
            ) {
                $ids[] = (string)$id;
            }
        }

        return $ids;
    }

    /**
     * Every part below a holder, depth first, with its holder and its position among its siblings
     *
     * @param list<PartInterface> $parts
     * @param string $holder
     * @return array<string, array{holder: string, position: int, part: PartInterface}>
     */
    private function index(array $parts, string $holder): array
    {
        $index = [];
        foreach ($parts as $position => $part) {
            $index[$part->getId()] = ['holder' => $holder, 'position' => $position, 'part' => $part];
            $index += $this->index($part->getChildren(), $part->getId());
        }

        return $index;
    }

    /**
     * A field's value with the names of every object inside it in one order, so equal values compare equal
     *
     * @param mixed $value
     * @return mixed
     */
    private function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $canonical = array_map(fn (mixed $inner): mixed => $this->canonical($inner), $value);
        if (!array_is_list($canonical)) {
            ksort($canonical, SORT_STRING);
        }

        return $canonical;
    }
}
