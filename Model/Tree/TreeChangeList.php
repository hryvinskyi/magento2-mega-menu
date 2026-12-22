<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeKind;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\TreeChangeListInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeDiffInterface;

/**
 * Lists the changes between two trees over the parts the tree difference names
 *
 * Each change stands where its part stands in the second tree, a removed part where it stood in the first. A changed
 * part lists the fields of its stored form that differ, its kind among them as `k`; titles per store view and the
 * display rule are each one field.
 */
class TreeChangeList implements TreeChangeListInterface
{
    private const TOP_LEVEL = '';
    private const KIND = 'k';

    /**
     * @param TreeDiffInterface $diff
     * @param FieldChanges $fields
     * @param PartChangeFactoryInterface $factory
     */
    public function __construct(
        private readonly TreeDiffInterface $diff,
        private readonly FieldChanges $fields,
        private readonly PartChangeFactoryInterface $factory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function between(TreeInterface $from, TreeInterface $to): array
    {
        $difference = $this->diff->between($from, $to);
        $before = $this->index($from->getParts(), self::TOP_LEVEL);
        $after = $this->index($to->getParts(), self::TOP_LEVEL);
        $changes = [];
        foreach ($difference->getAdded() as $id) {
            $changes[] = $this->change(TreeChangeKind::Added, $id, $after[$id], []);
        }
        foreach ($difference->getRemoved() as $id) {
            $changes[] = $this->change(TreeChangeKind::Removed, $id, $before[$id], []);
        }
        foreach ($difference->getMoved() as $id) {
            $changes[] = $this->change(TreeChangeKind::Moved, $id, $after[$id], []);
        }
        foreach ($difference->getChanged() as $id) {
            $fields = $this->fields->between(
                $this->stored($before[$id]['part']),
                $this->stored($after[$id]['part'])
            );
            $changes[] = $this->change(TreeChangeKind::Changed, $id, $after[$id], $fields);
        }

        return $changes;
    }

    /**
     * A change of a part at the place it holds in one of the trees
     *
     * @param TreeChangeKind $kind
     * @param string $id
     * @param array{holder: string, position: int, part: PartInterface} $place
     * @param list<FieldChangeInterface> $fields
     * @return TreeChangeInterface
     */
    private function change(
        TreeChangeKind $kind,
        string $id,
        array $place,
        array $fields
    ): TreeChangeInterface {
        return $this->factory->partChange($kind, $id, $place['holder'], $place['position'], $fields);
    }

    /**
     * A part's stored form without its identifier and its children: its kind and its own fields
     *
     * @param PartInterface $part
     * @return array<array-key, mixed>
     */
    private function stored(PartInterface $part): array
    {
        return [self::KIND => $part->getKind()] + $part->getValues()->toArray();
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
}
