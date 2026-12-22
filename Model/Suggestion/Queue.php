<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Magento\Framework\Exception\InputException;

/**
 * Expired claims can be replaced. Only the current, unexpired claim may complete its generation.
 *
 * @phpstan-import-type Job from ReviewData
 * @phpstan-import-type Result from Generation
 * @phpstan-import-type Basis from Snapshot
 * @phpstan-type Claim array{job:Job,basis:Basis}
 */
class Queue
{
    /**
     * @param ReviewStore $reviews
     * @param Snapshot $snapshots
     * @param UtcClockInterface $clock
     * @param Structure $structure
     */
    public function __construct(
        private readonly ReviewStore $reviews,
        private readonly Snapshot $snapshots,
        private readonly UtcClockInterface $clock,
        private readonly Structure $structure
    ) {
    }

    /**
     * Recheck starter requests against the current draft, including requests saved before an edit.
     *
     * @param bool $requested
     * @param Basis $basis
     * @return bool
     */
    public function initial(bool $requested, array $basis): bool
    {
        return $requested && $this->structure->isSeed($basis['tree']);
    }

    /**
     * Coalesce outstanding work for the same draft and base.
     *
     * @param int $menu
     * @param int $store
     * @param bool $initial
     * @param bool $nightly
     * @param bool $modelAvailable
     * @return void
     */
    public function request(
        int $menu,
        int $store,
        bool $initial,
        bool $nightly = false,
        bool $modelAvailable = false
    ): void {
        $this->reviews->locked($menu, $store, function (array $job) use ($initial, $nightly, $modelAvailable): void {
            $basis = $this->snapshots->read($job['menu'], $job['store']);
            $initial = $this->initial($initial, $basis);
            if ($initial && !$modelAvailable) {
                throw new InputException(__('Suggestion generation is unavailable. Check the settings.'));
            }
            $current = $this->current($job, $basis);
            if ($nightly && $this->initial($job['initial'], $basis)
                && ($job['state'] === 'failed' || ($current && $job['pending'] !== []))) {
                return;
            }
            if ($current && in_array($job['state'], ['queued', 'running'], true)) {
                if ($initial && !$job['initial']) {
                    throw new InputException(__('Wait for the current review to finish.'));
                }
                return;
            }
            $job['state'] = 'queued';
            $job['generation']++;
            $job['initial'] = $initial;
            $job['revision'] = $basis['revision'];
            $job['baseKey'] = $basis['baseKey'];
            $job['claim'] = $job['until'] = '';
            $job['pending'] = [];
            $this->reviews->save($job, $basis['baseId']);
        });
    }

    /**
     * Take an available job and bind its lease to the exact versions reviewed.
     *
     * @param int $menu
     * @param int $store
     * @return Claim|null
     */
    public function claim(int $menu, int $store): ?array
    {
        return $this->reviews->locked($menu, $store, function (array $job) use ($menu, $store): ?array {
            $now = $this->clock->now();
            if ($job['state'] !== 'queued'
                && ($job['state'] !== 'running' || $job['until'] > $now->format(Instant::FORMAT))) {
                return null;
            }
            $basis = $this->snapshots->available($menu, $store);
            if ($basis === null || !$this->current($job, $basis)) {
                $job['state'] = 'stale';
                $job['claim'] = $job['until'] = '';
                $this->reviews->save($job, $basis['baseId'] ?? 0);
                return null;
            }
            $job['initial'] = $this->initial($job['initial'], $basis);
            $job['state'] = 'running';
            $job['claim'] = bin2hex(random_bytes(16));
            $job['until'] = $now->modify('+10 minutes')->format(Instant::FORMAT);
            $this->reviews->save($job, $basis['baseId']);
            return compact('job', 'basis');
        });
    }

    /**
     * Commit results only while this worker still owns the generation.
     *
     * @param Claim $claim
     * @param Result|null $result
     * @return void
     */
    public function finish(array $claim, ?array $result): void
    {
        $taken = $claim['job'];
        $this->reviews->locked($taken['menu'], $taken['store'], function (array $job) use ($taken, $result): void {
            if ($job['state'] !== 'running' || $job['generation'] !== $taken['generation']
                || $job['claim'] !== $taken['claim'] || $job['until'] <= $this->clock->now()->format(Instant::FORMAT)) {
                return;
            }
            $basis = $this->snapshots->available($job['menu'], $job['store']);
            $job['claim'] = $job['until'] = '';
            $job['askedAt'] = $result['askedAt'] ?? $job['askedAt'];
            if ($basis === null || !$this->current($job, $basis)) {
                $job['state'] = 'stale';
                $this->reviews->save($job, $basis['baseId'] ?? 0);
                return;
            }
            $job['state'] = $result === null || $result['failed'] ? 'failed' : 'ready';
            if ($result !== null) {
                $job['pending'] = $result['pending'];
                $job['signals'] = $result['signals'];
            }
            $this->reviews->save($job, $basis['baseId']);
        });
    }

    /**
     * Compare both draft and campaign base.
     *
     * @param Job $job
     * @param Basis $basis
     * @return bool
     */
    public function current(array $job, array $basis): bool
    {
        return $job['revision'] === $basis['revision'] && $job['baseKey'] === $basis['baseKey'];
    }
}
