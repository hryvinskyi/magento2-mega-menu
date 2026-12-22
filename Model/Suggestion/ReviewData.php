<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;

/**
 * @phpstan-import-type Pending from Candidates
 * @phpstan-import-type Facts from Candidates
 * @phpstan-import-type State from SuggestionsInterface
 * @phpstan-import-type Signals from SuggestionsInterface as Totals
 * @phpstan-type Answer array{accepted:bool,tree:string,value:int,total:int}
 * @phpstan-type Job array{menu:int,store:int,generation:int,revision:int,baseKey:string,state:State,
 *    initial:bool,claim:string,until:string,askedAt:?string,signals:Totals,pending:list<Pending>,
 *    decisions:array<string,Answer>}
 */
class ReviewData
{
    /**
     * @param RowValues $values
     * @param ReviewText $text
     */
    public function __construct(private readonly RowValues $values, private readonly ReviewText $text)
    {
    }

    /**
     * Read one stored review, or an idle review when none has been requested.
     *
     * @param int $menu
     * @param int $store
     * @param array<array-key,mixed> $row
     * @return Job
     */
    public function read(int $menu, int $store, array $row): array
    {
        $state = $this->values->text($row, 'state');
        $signals = $this->decode($row, 'signals');
        $decisions = [];
        foreach ($this->decode($row, 'decisions') as $id => $answer) {
            if (!is_string($id) || !is_array($answer) || !is_bool($answer['accepted'] ?? null)) {
                throw new \UnexpectedValueException();
            }
            $decisions[$id] = ['accepted' => $answer['accepted'], 'tree' => $this->values->text($answer, 'tree'),
                'value' => $this->values->int($answer, 'value'), 'total' => $this->values->int($answer, 'total')];
        }
        return [
            'menu' => $menu, 'store' => $store, 'generation' => $this->values->int($row, 'generation'),
            'revision' => $this->values->int($row, 'revision'), 'baseKey' => $this->values->text($row, 'base_key'),
            'state' => in_array($state, ['queued', 'running', 'ready', 'stale', 'failed'], true) ? $state : 'idle',
            'initial' => $this->values->int($row, 'initial') === 1,
            'claim' => $this->values->text($row, 'claim'), 'until' => $this->values->text($row, 'lease_until'),
            'askedAt' => $this->values->textOrNull($row, 'asked_at'),
            'signals' => [
                'from' => $this->values->text($signals, 'from'), 'to' => $this->values->text($signals, 'to'),
                'clicks' => $this->values->int($signals, 'clicks'),
                'categories' => $this->values->int($signals, 'categories'),
                'terms' => $this->values->int($signals, 'terms'),
                'searches' => $this->values->int($signals, 'searches'),
            ],
            'pending' => $this->pending($row),
            'decisions' => $decisions,
        ];
    }

    /**
     * Read the stored suggestions that wait for an answer, leaving out those no sentence can be made for
     *
     * @param array<array-key,mixed> $row
     * @return list<Pending>
     */
    public function pending(array $row): array
    {
        return array_values(array_filter(
            array_map($this->proposal(...), array_values($this->decode($row, 'pending'))),
            $this->text->canSay(...)
        ));
    }

    /**
     * Reconstruct the public item from its stored action.
     *
     * @param mixed $row
     * @return Pending
     */
    private function proposal(mixed $row): array
    {
        if (!is_array($row) || !is_array($row['item'] ?? null)) {
            throw new \UnexpectedValueException();
        }
        $item = $row['item'];
        $action = $item['action'] ?? null;
        if (!in_array($action, ['add', 'move', 'regroup', 'starter', 'translation', 'title'], true)) {
            throw new \UnexpectedValueException();
        }
        return [
            'item' => [
                'action' => $action,
                'kind' => in_array($action, ['translation', 'title'], true) ? $action : 'structure',
                'ai' => !in_array($action, ['add', 'move'], true), 'id' => $this->values->text($item, 'id'),
                'target' => $this->values->text($item, 'target'), 'location' => $this->values->text($item, 'location'),
                'current' => $this->values->text($item, 'current'),
                'proposed' => $this->values->text($item, 'proposed'),
                'reason' => $this->values->text($item, 'reason'),
            ],
            'reasonKey' => $this->values->text($row, 'reasonKey'),
            'facts' => $this->facts($row['facts'] ?? null),
            'locale' => $this->values->text($row, 'locale'),
            'code' => $this->values->text($row, 'code'),
            'changes' => $this->values->text($row, 'changes'), 'value' => $this->values->int($row, 'value'),
            'total' => $this->values->int($row, 'total'),
        ];
    }

    /**
     * Read what a suggestion rests on, keeping only what has the type its sentences expect
     *
     * @param mixed $stored
     * @return Facts
     */
    private function facts(mixed $stored): array
    {
        $facts = ['texts' => [], 'numbers' => [], 'lists' => []];
        foreach ($this->part($stored, 'texts') as $name => $text) {
            if (is_string($text)) {
                $facts['texts'][$name] = $text;
            }
        }
        foreach ($this->part($stored, 'numbers') as $name => $number) {
            if (is_int($number)) {
                $facts['numbers'][$name] = $number;
            }
        }
        foreach ($this->part($stored, 'lists') as $name => $list) {
            if (is_array($list)) {
                $facts['lists'][$name] = array_values(array_filter($list, is_string(...)));
            }
        }

        return $facts;
    }

    /**
     * Read one kind of facts by their names
     *
     * @param mixed $stored
     * @param string $kind
     * @return array<string,mixed>
     */
    private function part(mixed $stored, string $kind): array
    {
        $part = is_array($stored) ? $stored[$kind] ?? null : null;

        return is_array($part) ? array_filter($part, is_string(...), ARRAY_FILTER_USE_KEY) : [];
    }

    /**
     * Decode one JSON column, rejecting invalid documents.
     *
     * @param array<array-key,mixed> $row
     * @param string $key
     * @return array<array-key,mixed>
     */
    private function decode(array $row, string $key): array
    {
        $decoded = json_decode($this->values->textOrNull($row, $key) ?? '[]', true, 16, JSON_THROW_ON_ERROR);
        return is_array($decoded) ? $decoded : throw new \UnexpectedValueException();
    }
}
