<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenuApi\Api\Exception\PublishRefusedException;
use Hryvinskyi\MegaMenuApi\Api\PublishRefusal;

/**
 * When a publish set for a time goes live: an instant after now, kept in UTC
 *
 * The time may be given in any zone; what is compared and kept is the instant it names, so a wall clock that reads
 * later than UTC's does not make a time ahead. A time that is not after now, to the second, is refused.
 */
class PublishTime
{
    /**
     * @param UtcClockInterface $clock
     */
    public function __construct(private readonly UtcClockInterface $clock)
    {
    }

    /**
     * Get the instant a publish set for a time goes live, as the tables keep it
     *
     * @param \DateTimeImmutable $at
     * @param \DateTimeImmutable|null $now The instant the menu lock was acquired
     * @return string UTC, `Y-m-d H:i:s`
     * @throws PublishRefusedException When the time is not after now
     */
    public function ahead(\DateTimeImmutable $at, ?\DateTimeImmutable $now = null): string
    {
        $now ??= $this->clock->now();
        if ($at->getTimestamp() <= $now->getTimestamp()) {
            throw new PublishRefusedException(
                __(
                    'A publish is set for a time after now: %1 UTC is not.',
                    gmdate(Instant::FORMAT, $at->getTimestamp())
                ),
                PublishRefusal::TimeNotAhead
            );
        }

        return gmdate(Instant::FORMAT, $at->getTimestamp());
    }
}
