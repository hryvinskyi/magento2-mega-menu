<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tick;

use Hryvinskyi\CategoryAvailability\Api\RequestRecountInterface;
use Hryvinskyi\MegaMenu\Model\Cache\WriterPurger;
use Psr\Log\LoggerInterface;

/**
 * Follows what the request in progress changed at once, without waiting for the scheduled pass
 *
 * 1. Retry outstanding cache purges, as the scheduled pass does: a menu that is written again as it was purges
 *    nothing, so a purge that failed is made up for here or nowhere while the schedule does not run.
 * 2. Count the availability of what this request changed in the catalogue. A category that ran empty by it marks the
 *    written menus stale, so this comes before the marks.
 * 3. The marks: one write of every menu follows all there are, whoever made them.
 *
 * It waits a while for a write that is running. That write may have read the shop before this change was made, and
 * then its marks are still there and are followed here; when it read the change too, the marks are gone and nothing
 * is written. A step that fails is logged and the next one still runs; a mark that could not be followed stays for
 * the next change or the scheduled pass.
 */
class FollowNow
{
    /**
     * How long another write of the menus is waited for, in seconds
     */
    private const WAIT = 30;
    private const FAILED = 'A step of bringing the mega menus up to date after a change failed.';

    /**
     * @param WriterPurger $purger
     * @param RequestRecountInterface $availability
     * @param StalePass $stale
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly WriterPurger $purger,
        private readonly RequestRecountInterface $availability,
        private readonly StalePass $stale,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Follow the change
     *
     * @return void
     */
    public function run(): void
    {
        $steps = [
            'cache purges' => $this->purger->retry(...),
            'availability' => $this->availability->recount(...),
            'marks' => fn () => $this->stale->run(self::WAIT),
        ];
        foreach ($steps as $name => $work) {
            try {
                $work();
            } catch (\Throwable $failure) {
                $this->logger->error(self::FAILED, ['step' => $name, 'exception' => $failure]);
            }
        }
    }
}
