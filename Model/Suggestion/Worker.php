<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Psr\Log\LoggerInterface;

class Worker
{
    /**
     * @param Queue $queue
     * @param ReviewStore $reviews
     * @param Generation $generation
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Queue $queue,
        private readonly ReviewStore $reviews,
        private readonly Generation $generation,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Process the next available jobs independently.
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->reviews->due() as [$menu, $store]) {
            try {
                $this->process($menu, $store);
            } catch (\Throwable $failure) {
                $this->logger->error(
                    'Could not complete the suggestion review.',
                    ['menu' => $menu, 'store' => $store, 'exception' => $failure]
                );
            }
        }
    }

    /**
     * Generate outside the transaction and finish under the claim.
     *
     * @param int $menu
     * @param int $store
     * @return void
     */
    public function process(int $menu, int $store): void
    {
        $claim = $this->queue->claim($menu, $store);
        if ($claim === null) {
            return;
        }
        try {
            $result = $this->generation->generate($claim['job'], $claim['basis']);
        } catch (\Throwable $failure) {
            $this->logger->error(
                'Suggestion generation failed.',
                ['menu' => $menu, 'store' => $store, 'exception' => $failure]
            );
            $result = null;
        }
        $this->queue->finish($claim, $result);
    }
}
