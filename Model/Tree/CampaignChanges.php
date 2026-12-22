<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenu\Model\Tree\Change\SetOperation;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeKind;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\TreeChangeListInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\CampaignChangesInterface;

/**
 * Works out a campaign's changes by walking the edited tree, top level first and each part before its children,
 * and bringing a copy of the regular menu to it one change at a time
 *
 * Every change is applied to the copy as it is worked out, with the operations that apply it when the campaign
 * runs, so a position always counts the parts the copy holds at that moment. A part the copy lacks is added with
 * the parts inside it that the copy lacks too; a part under another holder is moved there; a part the tree
 * difference names as moved among its siblings is put after the sibling it follows in the edited tree; fields that
 * differ are set, and a field the edited part no longer has is set to null, which takes it away. What a set cannot
 * change — the kind, the submenu — is a remove and an add of the part. Obsolete branches go before a move can
 * take them past the depth limit. A branch with parts to keep waits for them to move out first. A move passed
 * over because of depth can then succeed on the next pass. Each pass must reduce the remaining differences.
 */
class CampaignChanges implements CampaignChangesInterface
{
    private const TOP_LEVEL = '';
    private const KIND = 'k';
    private const ID = 'id';
    private const KIDS = 'kids';
    private const HOLDER = 'in';
    private const POSITION = 'to';
    private const PART = 'part';
    private const ADD = 'add';
    private const MOVE = 'move';
    private const REMOVE = 'remove';
    private const SET = 'set';

    /**
     * @param TreeChangeListInterface $list
     * @param TreeChangesInterface $changes
     * @param TreeChangeFactoryInterface $factory
     * @param ValuesReader $reader
     * @param FieldChanges $fields
     */
    public function __construct(
        private readonly TreeChangeListInterface $list,
        private readonly TreeChangesInterface $changes,
        private readonly TreeChangeFactoryInterface $factory,
        private readonly ValuesReader $reader,
        private readonly FieldChanges $fields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function between(TreeInterface $regular, TreeInterface $edited): array
    {
        $working = $regular;
        $changes = [];
        $remaining = $this->list->between($working, $edited);
        while ($remaining !== []) {
            $moved = [];
            foreach ($remaining as $listed) {
                $id = $listed->getPartId();
                if ($listed->getKind() === TreeChangeKind::Moved) {
                    $moved[$id] = true;
                }
                if ($listed->getKind() !== TreeChangeKind::Removed) {
                    continue;
                }
                $part = $working->find($id);
                if ($part !== null && !$this->keepsDescendant($part, $edited)) {
                    $this->record(self::REMOVE, $id, [], $working, $changes);
                }
            }
            $this->walk($edited->getParts(), self::TOP_LEVEL, $moved, $working, $changes);
            $next = $this->list->between($working, $edited);
            if (count($next) >= count($remaining)) {
                throw new InvalidTreeException(
                    __('The edited menu cannot be written as changes of the regular menu.'),
                    ''
                );
            }
            $remaining = $next;
        }

        return $changes;
    }

    /**
     * Whether removing this branch would take a part that still needs to move out
     *
     * @param PartInterface $part
     * @param TreeInterface $edited
     * @return bool
     */
    private function keepsDescendant(PartInterface $part, TreeInterface $edited): bool
    {
        foreach ($part->getChildren() as $child) {
            if ($edited->find($child->getId()) !== null || $this->keepsDescendant($child, $edited)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Bring the copy to the parts of one holder of the edited tree, and to everything inside them
     *
     * @param list<PartInterface> $parts
     * @param string $holderId
     * @param array<string,true> $moved
     * @param TreeInterface $working
     * @param list<ChangeInterface> $changes
     * @return void
     * @throws InvalidTreeException
     */
    private function walk(
        array $parts,
        string $holderId,
        array $moved,
        TreeInterface &$working,
        array &$changes
    ): void {
        $previous = null;
        foreach ($parts as $part) {
            $this->place($part, $holderId, $previous, $moved, $working, $changes);
            $this->walk($part->getChildren(), $part->getId(), $moved, $working, $changes);
            $previous = $part->getId();
        }
    }

    /**
     * Bring the copy to one part of the edited tree: where it stands and what it holds
     *
     * @param PartInterface $part
     * @param string $holderId
     * @param string|null $previousId the sibling the part follows in the edited tree; null for the first
     * @param array<string,true> $moved
     * @param TreeInterface $working
     * @param list<ChangeInterface> $changes
     * @return void
     * @throws InvalidTreeException
     */
    private function place(
        PartInterface $part,
        string $holderId,
        ?string $previousId,
        array $moved,
        TreeInterface &$working,
        array &$changes
    ): void {
        $partId = $part->getId();
        $current = $working->find($partId);
        $fields = $current === null ? [] : $this->fields->between($this->stored($current), $this->stored($part));
        if ($current !== null && $this->reshapes($fields)) {
            $this->record(self::REMOVE, $partId, [], $working, $changes);
            $current = null;
        }
        $position = $this->position($working, $holderId, $partId, $previousId);
        if ($current === null) {
            $this->record(self::ADD, $partId, [
                self::HOLDER => $holderId,
                self::POSITION => $position,
                self::PART => array_diff_key($this->entry($part, $working), [self::ID => true]),
            ], $working, $changes);

            return;
        }
        $move = $this->move($working, $partId, $holderId, $position, isset($moved[$partId]));
        if ($move !== null) {
            $this->record(self::MOVE, $partId, $move, $working, $changes);
        }
        if ($fields !== []) {
            $this->record(self::SET, $partId, $this->settings($fields), $working, $changes);
        }
    }

    /**
     * Arguments for moving a part to its edited position, or null if it already stands there
     *
     * A part that stays under its holder is moved only when the tree difference names it as moved: the others keep
     * their order, which is the edited tree's, whatever stands between them before it is removed.
     *
     * @param TreeInterface $working
     * @param string $partId
     * @param string $holderId
     * @param int $position
     * @param bool $moved
     * @return array<string, int|string>|null
     */
    private function move(
        TreeInterface $working,
        string $partId,
        string $holderId,
        int $position,
        bool $moved
    ): ?array {
        if (($working->parentOf($partId)?->getId() ?? self::TOP_LEVEL) !== $holderId) {
            return [self::POSITION => $position, self::HOLDER => $holderId];
        }
        $standsAt = array_search($partId, $this->ids($working, $holderId), true);

        return $moved && $standsAt !== $position ? [self::POSITION => $position] : null;
    }

    /**
     * The position after the preceding sibling, counted without the moving part
     *
     * @param TreeInterface $working
     * @param string $holderId
     * @param string $partId
     * @param string|null $previousId
     * @return int
     */
    private function position(TreeInterface $working, string $holderId, string $partId, ?string $previousId): int
    {
        if ($previousId === null) {
            return 0;
        }
        $others = array_values(array_filter(
            $this->ids($working, $holderId),
            static fn (string $id): bool => $id !== $partId
        ));
        $at = array_search($previousId, $others, true);

        return $at === false ? count($others) : $at + 1;
    }

    /**
     * The identifiers of a holder's children in the copy
     *
     * @param TreeInterface $working
     * @param string $holderId
     * @return list<string>
     */
    private function ids(TreeInterface $working, string $holderId): array
    {
        $children = $holderId === self::TOP_LEVEL
            ? $working->getParts()
            : ($working->find($holderId)?->getChildren() ?? []);

        return array_map(static fn (PartInterface $child): string => $child->getId(), $children);
    }

    /**
     * A part of the edited tree in its stored form, with only the parts inside it that the copy lacks
     *
     * @param PartInterface $part
     * @param TreeInterface $working
     * @return array<array-key, mixed>
     */
    private function entry(PartInterface $part, TreeInterface $working): array
    {
        $entry = [self::ID => $part->getId()] + $this->stored($part);
        $kids = [];
        foreach ($part->getChildren() as $child) {
            if ($working->find($child->getId()) === null) {
                $kids[] = $this->entry($child, $working);
            }
        }
        if ($kids !== []) {
            $entry[self::KIDS] = $kids;
        }

        return $entry;
    }

    /**
     * Whether the fields that differ include one a set cannot change
     *
     * @param list<FieldChangeInterface> $fields
     * @return bool
     */
    private function reshapes(array $fields): bool
    {
        foreach ($fields as $field) {
            if (in_array($field->getField(), SetOperation::UNSETTABLE, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The arguments of a set: every field that differs, with its value in the edited tree
     *
     * @param list<FieldChangeInterface> $fields
     * @return array<string, mixed>
     */
    private function settings(array $fields): array
    {
        $settings = [];
        foreach ($fields as $field) {
            $settings[$field->getField()] = $field->getAfter();
        }

        return $settings;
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
     * Keep only changes that the operations applied to the copy
     *
     * @param string $operation
     * @param string $partId
     * @param array<array-key,mixed> $arguments
     * @param TreeInterface $working
     * @param list<ChangeInterface> $changes
     * @return void
     * @throws InvalidTreeException
     */
    private function record(
        string $operation,
        string $partId,
        array $arguments,
        TreeInterface &$working,
        array &$changes
    ): void {
        $change = $this->factory->change($operation, $partId, $this->reader->read($arguments, ''));
        $next = $this->changes->apply($working, [$change]);
        if ($next !== $working) {
            $working = $next;
            $changes[] = $change;
        }
    }
}
