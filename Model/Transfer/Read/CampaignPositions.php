<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat as F;

/**
 * Sibling order in the file as each campaign change takes effect. An omitted part still occupies its slot
 * there, but has no fields in the imported menu and does not count towards a destination in that menu.
 *
 * @phpstan-type Order array{holders: array<string,string>, kids: array<string,list<string>>,
 *     fields: array<string,array<array-key,mixed>>}
 */
class CampaignPositions
{
    /**
     * Index the regular menu before applying any campaign changes.
     *
     * @param array<array-key,mixed> $original
     * @param array<array-key,mixed> $imported
     * @return Order
     */
    public function regular(array $original, array $imported): array
    {
        $order = ['holders' => [], 'kids' => [], 'fields' => []];
        $this->index($order, '', '', $original, $imported);

        return $order;
    }

    /**
     * The holders around an addition, innermost first, for checking its fields in their actual place.
     *
     * A change whose holder is gone can only be checked when it applies again.
     *
     * @param Order $order
     * @param mixed $holder
     * @return list<array<array-key,mixed>>|null
     */
    public function holders(array $order, mixed $holder): ?array
    {
        $holders = [];
        while ($holder !== '') {
            if (!is_string($holder) || !isset($order['fields'][$holder]) || count($holders) >= F::MAX_DEPTH) {
                return null;
            }
            $holders[] = $order['fields'][$holder];
            $holder = $order['holders'][$holder];
        }

        return $holders;
    }

    /**
     * Record an addition, including one left out altogether.
     *
     * @param Order $order
     * @param array<array-key,mixed> $change
     * @param array<array-key,mixed> $original
     * @param array<array-key,mixed>|null $imported
     * @return void
     */
    public function add(array &$order, array &$change, array $original, ?array $imported): void
    {
        $id = $change['id'] ?? null;
        $holder = $change['in'] ?? null;
        if (!is_string($id) || isset($order['fields'][$id])
            || !is_string($holder) || !isset($order['holders'][$holder])
        ) {
            return;
        }
        if (isset($order['holders'][$id])) {
            if ($imported === null || !isset($order['fields'][$holder])) {
                return;
            }
            // Replay can use an omitted identifier. Retire its old slot before counting siblings.
            $from = $order['holders'][$id];
            $order['kids'][$from] = array_values(array_diff($order['kids'][$from], [$id]));
            $this->forget($order, $id);
        }
        $this->index($order, $id, $holder, $original, $imported);
        $this->insert($order, $change, $id, $holder);
    }

    /**
     * A move counts its destination after the moving part leaves its old siblings.
     *
     * @param Order $order
     * @param array<array-key,mixed> $change
     * @return void
     */
    public function relocate(array &$order, array &$change): void
    {
        $id = $change['id'] ?? null;
        if (!in_array($change['op'] ?? null, ['move', 'remove'], true)
            || !is_string($id) || $id === '' || !isset($order['holders'][$id])
        ) {
            return;
        }
        $from = $order['holders'][$id];
        $holder = $change['in'] ?? $from;
        if (!is_string($holder) || !isset($order['holders'][$holder])) {
            return;
        }
        $order['kids'][$from] = array_values(array_diff($order['kids'][$from], [$id]));
        if ($change['op'] === 'remove') {
            $this->forget($order, $id);

            return;
        }
        $order['holders'][$id] = $holder;
        $this->insert($order, $change, $id, $holder);
    }

    /**
     * Translate the destination but record the insertion at its original position.
     *
     * @param Order $order
     * @param array<array-key,mixed> $change
     * @param string $id
     * @param string $holder
     * @return void
     */
    private function insert(array &$order, array &$change, string $id, string $holder): void
    {
        $to = $change['to'] ?? null;
        if (!is_int($to) || $to < 0) {
            return;
        }
        $siblings = $order['kids'][$holder];
        $position = $to;
        foreach (array_slice($siblings, 0, $to) as $before) {
            if (!isset($order['fields'][$before])) {
                --$position;
            }
        }
        $change['to'] = $position;
        array_splice($siblings, min($to, count($siblings)), 0, [$id]);
        $order['kids'][$holder] = $siblings;
    }

    /**
     * Pair each original child with the fields it kept, by identifier.
     *
     * @param Order $order
     * @param string $id
     * @param string $holder
     * @param array<array-key,mixed> $original
     * @param array<array-key,mixed>|null $imported
     * @return void
     */
    private function index(array &$order, string $id, string $holder, array $original, ?array $imported): void
    {
        $standing = [];
        $kids = $imported[F::KIDS] ?? [];
        foreach (is_array($kids) ? $kids : [] as $child) {
            if (is_array($child) && is_string($child['id'] ?? null)) {
                $standing[$child['id']] = $child;
            }
        }
        if ($imported !== null) {
            $order['fields'][$id] = ['id' => $id] + array_diff_key($imported, [F::KIDS => true]);
        }
        $order['holders'][$id] = $holder;
        $order['kids'][$id] = [];
        $kids = $original[F::KIDS] ?? [];
        foreach (is_array($kids) ? $kids : [] as $child) {
            if (!is_array($child) || !is_string($child['id'] ?? null) || isset($order['holders'][$child['id']])) {
                continue;
            }
            $childId = $child['id'];
            $order['kids'][$id][] = $childId;
            $this->index($order, $childId, $id, $child, $standing[$childId] ?? null);
        }
    }

    /**
     * Release identifiers removed with their branch so later additions can reuse them.
     *
     * @param Order $order
     * @param string $id
     * @return void
     */
    private function forget(array &$order, string $id): void
    {
        $kids = $order['kids'][$id] ?? [];
        unset($order['holders'][$id], $order['fields'][$id], $order['kids'][$id]);
        foreach ($kids as $child) {
            $this->forget($order, $child);
        }
    }
}
