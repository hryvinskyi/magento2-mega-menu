<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Cache;

use Psr\Log\LoggerInterface;

/**
 * Keeps the writer's exact tags when a purge fails. An unchanged rewrite cannot recover them.
 */
class WriterPurger implements CachePurgerInterface
{
    /**
     * @param CachePurgerInterface $purger
     * @param PendingPurgesInterface $pending
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CachePurgerInterface $purger,
        private readonly PendingPurgesInterface $pending,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @inheritDoc
     */
    public function purge(array $tags): void
    {
        try {
            $this->purger->purge($tags);
        } catch (\Throwable $failure) {
            try {
                $this->pending->record($tags);
            } catch (\Throwable $storageFailure) {
                $this->logger->error(
                    'A failed mega menu cache purge could not be recorded.',
                    ['tags' => $tags, 'exception' => $storageFailure]
                );
            }
            throw $failure;
        }
    }

    /**
     * Retry each outstanding purge once, leaving a failed batch in place for the next pass.
     *
     * @return void
     */
    public function retry(): void
    {
        foreach ($this->pending->pending() as $id => $tags) {
            try {
                $this->purger->purge($tags);
                $this->pending->acknowledge($id);
            } catch (\Throwable $failure) {
                $this->logger->error(
                    'A pending mega menu cache purge could not be completed.',
                    ['tags' => $tags, 'exception' => $failure]
                );
            }
        }
    }
}
