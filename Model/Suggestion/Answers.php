<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;
use Magento\Framework\Exception\InputException;

/**
 * @phpstan-import-type Job from ReviewData
 * @phpstan-import-type Pending from Candidates
 * @phpstan-import-type Basis from Snapshot
 * @phpstan-type Selection array{basis:Basis,rows:non-empty-list<Pending>}
 */
class Answers
{
    /**
     * @param Snapshot $snapshots
     * @param ReviewStore $reviews
     * @param Candidates $candidates
     * @param StoreViewLocaleInterface $locales
     * @param StoreViewScopeInterface $views
     * @param DraftContentFactoryInterface $content
     * @param VersionEditingInterface $editing
     */
    public function __construct(
        private readonly Snapshot $snapshots,
        private readonly ReviewStore $reviews,
        private readonly Candidates $candidates,
        private readonly StoreViewLocaleInterface $locales,
        private readonly StoreViewScopeInterface $views,
        private readonly DraftContentFactoryInterface $content,
        private readonly VersionEditingInterface $editing
    ) {
    }

    /**
     * Match every requested item to the exact review and version.
     *
     * @param Job $job
     * @param int $generation
     * @param int $revision
     * @param string $baseKey
     * @param list<string> $ids
     * @return Selection
     */
    public function select(array $job, int $generation, int $revision, string $baseKey, array $ids): array
    {
        $basis = $this->snapshots->read($job['menu'], $job['store']);
        if (!in_array($job['state'], ['ready', 'failed'], true) || $generation !== $job['generation']
            || $revision !== $job['revision'] || $revision !== $basis['revision']
            || $baseKey !== $basis['baseKey'] || $baseKey !== $job['baseKey']) {
            throw new StaleDraftException(__('The suggestions have changed. Review them again.'));
        }
        if ($ids === [] || count($ids) !== count(array_unique($ids))) {
            throw new InputException(__('Choose each suggestion once.'));
        }
        $pending = [];
        foreach ($job['pending'] as $row) {
            $pending[$row['item']['id']] = $row;
        }
        $rows = [];
        foreach ($ids as $id) {
            $row = $pending[$id] ?? throw new StaleDraftException(__('This suggestion is no longer waiting.'));
            if (count($ids) > 1 && $row['item']['kind'] !== 'translation') {
                throw new InputException(__('Only translations can be accepted together.'));
            }
            if (in_array($row['item']['kind'], ['title', 'translation'], true)
                && (($row['locale'] ?? '') === '' || $row['locale'] !== $this->locales->localeOf($job['store'])
                    || ($row['code'] ?? '') !== $this->views->codeOf($job['store']))) {
                throw new StaleDraftException(__('The suggestions have changed. Review them again.'));
            }
            $rows[] = $row;
        }
        return compact('basis', 'rows');
    }

    /**
     * Preview the same changes that acceptance will apply.
     *
     * @param int $store
     * @param Selection $selection
     * @param string|null $text
     * @return array{before:TreeInterface,after:TreeInterface}
     */
    public function compare(int $store, array $selection, ?string $text): array
    {
        $rows = $selection['rows'];
        $first = $rows[0]['item'];
        if ($text !== null && (count($rows) !== 1 || $first['kind'] === 'structure')) {
            throw new InputException(__('Only one title can be edited at a time.'));
        }
        $before = $selection['basis'][$first['action'] === 'regroup' ? 'base' : 'tree'];
        try {
            $after = $this->candidates->apply($before, $rows, $this->views->codeOf($store), $text);
        } catch (\DomainException | InvalidTreeException) {
            throw new InputException(__('The proposed change is invalid. Check the title or refresh the suggestions.'));
        }
        return compact('before', 'after');
    }

    /**
     * Save the reviewed changes and record their answers under the caller’s menu lock.
     *
     * @param Job $job
     * @param Selection $selection
     * @param string $actor
     * @param string|null $text
     * @return int
     */
    public function accept(array $job, array $selection, string $actor, ?string $text): int
    {
        $after = $this->compare($job['store'], $selection, $text)['after'];
        $first = $selection['rows'][0]['item'];
        if ($first['action'] === 'regroup') {
            $saved = $this->editing->saveCampaignTree(
                $job['menu'],
                $first['proposed'],
                $after,
                $job['baseKey'],
                null,
                null,
                $actor,
                null,
                null
            );
        } else {
            $draft = $selection['basis']['draft'];
            $design = $draft->getDesign() ?? throw new \LogicException();
            $saved = $this->editing->saveDraft(
                $job['menu'],
                $this->content->create($after, $design, $draft->getPlacement()),
                $actor,
                $job['revision']
            );
        }
        if ($first['action'] === 'starter') {
            $job['initial'] = false;
        }
        $this->record($job, $selection, true);
        return $saved->getId();
    }

    /**
     * Keep the evidence behind each decision and advance the remaining review.
     *
     * @param Job $job
     * @param Selection $selection
     * @param bool $accepted
     * @return void
     */
    public function record(array $job, array $selection, bool $accepted): void
    {
        $answered = [];
        foreach ($selection['rows'] as $row) {
            $id = $row['item']['id'];
            $answered[$id] = true;
            $job['decisions'][$id] = ['accepted' => $accepted, 'tree' => $selection['basis']['fingerprint'],
                'value' => $row['value'], 'total' => $row['total']];
        }
        $basis = $this->snapshots->read($job['menu'], $job['store']);
        $job['pending'] = array_values(array_filter(
            $job['pending'],
            static fn (array $row): bool => !isset($answered[$row['item']['id']])
        ));
        $job['revision'] = $basis['revision'];
        $job['baseKey'] = $basis['baseKey'];
        $this->reviews->save($job, $basis['baseId']);
    }
}
