<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Suggestion\FirstDraftStateInterface;

/**
 * Reads the state of a first proposal from the stored review of each store view of the draft
 *
 * Only a review asked for as a first draft counts, and only while the draft and what it is compared with are the ones
 * it was asked for. A review that failed after it had made proposals still waits with those.
 *
 * @phpstan-import-type Job from ReviewData
 */
class FirstDraftState implements FirstDraftStateInterface
{
    private const ON_THE_WAY = ['queued', 'running'];
    private const FINISHED = ['ready', 'failed'];

    /**
     * @param ReviewStore $reviews
     * @param Snapshot $snapshots
     * @param Queue $queue
     */
    public function __construct(
        private readonly ReviewStore $reviews,
        private readonly Snapshot $snapshots,
        private readonly Queue $queue
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $menuId): string
    {
        $states = [];
        foreach ($this->snapshots->storesOf($menuId) as $storeId) {
            $job = $this->reviews->read($menuId, $storeId);
            if ($job['initial'] && $this->queue->current($job, $this->snapshots->read($menuId, $storeId))) {
                $states[] = $this->stateOf($job);
            }
        }

        return array_values(array_intersect([self::ASKED, self::READY, self::FAILED], $states))[0] ?? self::NONE;
    }

    /**
     * The state of one review
     *
     * @param Job $job
     * @return string
     */
    private function stateOf(array $job): string
    {
        if (in_array($job['state'], self::ON_THE_WAY, true)) {
            return self::ASKED;
        }
        if ($job['pending'] !== [] && in_array($job['state'], self::FINISHED, true)) {
            return self::READY;
        }

        return $job['state'] === 'failed' ? self::FAILED : self::NONE;
    }
}
