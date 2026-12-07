<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Schedule;

use Hryvinskyi\MegaMenu\Model\Tick\Tick;
use Hryvinskyi\MegaMenuApi\Api\ScheduledWorkInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads from the platform's cron schedule when the every-minute pass last finished
 *
 * The cron runner records each run of a job with the instant it finished, in UTC; the latest of the pass's job code
 * is the answer. While cron does not run, nothing is recorded and the answer stays where it was.
 */
class ScheduledWork implements ScheduledWorkInterface
{
    private const TABLE = 'cron_schedule';
    private const LAST = 'last_finished_at';

    /**
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * @inheritDoc
     */
    public function lastRunAt(): ?string
    {
        $connection = $this->resource->getConnection();
        $last = (string)$connection->fetchOne(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), [self::LAST => 'MAX(finished_at)'])
                ->where('job_code = ?', Tick::JOB_CODE)
        );

        return $last !== '' ? $last : null;
    }
}
