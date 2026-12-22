<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewNameInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;

class Suggestions implements SuggestionsInterface
{
    /**
     * @param Settings $settings
     * @param ProviderPoolInterface $providers
     * @param Queue $queue
     * @param ReviewStore $reviews
     * @param ReviewText $text
     * @param Snapshot $snapshots
     * @param Answers $answers
     * @param StoreViewNameInterface $names
     */
    public function __construct(
        private readonly Settings $settings,
        private readonly ProviderPoolInterface $providers,
        private readonly Queue $queue,
        private readonly ReviewStore $reviews,
        private readonly ReviewText $text,
        private readonly Snapshot $snapshots,
        private readonly Answers $answers,
        private readonly StoreViewNameInterface $names
    ) {
    }

    /**
     * @inheritDoc
     */
    public function storeIdsOf(int $menuId): array
    {
        return $this->snapshots->storesOf($menuId);
    }

    /**
     * @inheritDoc
     */
    public function waiting(int $menuId, ?int $storeId = null): int
    {
        return $this->reviews->waiting($menuId, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function waitingEverywhere(): int
    {
        return $this->reviews->waiting();
    }

    /**
     * @inheritDoc
     */
    public function request(int $menuId, bool $initial = false): void
    {
        $stores = $this->storeIdsOf($menuId);
        if ($stores === []) {
            throw new NoSuchEntityException(__('This store view is unavailable.'));
        }
        foreach ($stores as $store) {
            $this->refresh($menuId, $store, $initial);
        }
    }

    /**
     * @inheritDoc
     */
    public function modelAvailable(): bool
    {
        $provider = $this->settings->ai() ? $this->providers->available() : null;

        return $provider !== null && !($provider->status()['exhausted'] ?? false);
    }

    /**
     * @inheritDoc
     */
    public function status(): array
    {
        return $this->providers->available()?->status()
            ?? ['available' => false, 'model' => '', 'budget' => '', 'spent' => ''];
    }

    /**
     * @inheritDoc
     */
    public function refresh(int $menuId, int $storeId, bool $initial = false): void
    {
        if (!$this->settings->enabled()) {
            throw new InputException(__('Suggestion generation is unavailable. Check the settings.'));
        }
        $this->queue->request($menuId, $storeId, $initial, modelAvailable: $initial && $this->modelAvailable());
    }

    /**
     * @inheritDoc
     */
    public function review(int $menuId, int $storeId): array
    {
        $basis = $this->snapshots->read($menuId, $storeId);
        $job = $this->reviews->read($menuId, $storeId);
        $state = $job['state'];
        if ($state !== 'idle' && !$this->queue->current($job, $basis)) {
            $state = 'stale';
        }
        $view = $this->names->nameOf($storeId);
        $accepted = count(array_filter(array_column($job['decisions'], 'accepted')));
        return [
            'generation' => $job['generation'], 'revision' => $basis['revision'], 'baseKey' => $basis['baseKey'],
            'state' => $state, 'initial' => $this->queue->initial($job['initial'], $basis),
            'look' => $this->settings->look(),
            'ai' => $this->modelAvailable(), 'askedAt' => $job['askedAt'], 'accepted' => $accepted,
            'rejected' => count($job['decisions']) - $accepted, 'signals' => $job['signals'],
            'items' => in_array($state, ['ready', 'failed'], true)
                ? array_map(fn (array $row): array => $this->text->item($row, $view), $job['pending']) : [],
        ];
    }

    /**
     * @inheritDoc
     */
    public function preview(
        int $menuId,
        int $storeId,
        int $generation,
        int $revision,
        string $baseKey,
        string $id
    ): array {
        $job = $this->reviews->read($menuId, $storeId);
        $selection = $this->answers->select($job, $generation, $revision, $baseKey, [$id]);
        return $this->answers->compare($storeId, $selection, null);
    }

    /**
     * @inheritDoc
     */
    public function accept(
        int $menuId,
        int $storeId,
        int $generation,
        int $revision,
        string $baseKey,
        array $ids,
        string $actor,
        ?string $text = null
    ): int {
        return $this->reviews->locked($menuId, $storeId, fn (array $job): int => $this->answers->accept(
            $job,
            $this->answers->select($job, $generation, $revision, $baseKey, $ids),
            $actor,
            $text
        ));
    }

    /**
     * @inheritDoc
     */
    public function reject(
        int $menuId,
        int $storeId,
        int $generation,
        int $revision,
        string $baseKey,
        string $id
    ): void {
        $this->reviews->locked(
            $menuId,
            $storeId,
            function (array $job) use ($generation, $revision, $baseKey, $id): void {
                $selection = $this->answers->select($job, $generation, $revision, $baseKey, [$id]);
                $this->answers->record($job, $selection, false);
            }
        );
    }
}
