<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Tick;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Cron\Model\ConfigInterface;
use PHPUnit\Framework\TestCase;

class CronGroupsTest extends TestCase
{
    public function testTheMinuteJobsCanRunTogetherWithoutRunningAddressChecksOrOtherModules(): void
    {
        $groups = Objects::get(ConfigInterface::class)->getJobs();
        $jobs = $groups['hryvinskyi_mega_menu'] ?? [];
        self::assertIsArray($jobs);
        self::assertArrayHasKey('hryvinskyi_mega_menu_tick', $jobs);
        self::assertArrayHasKey('hryvinskyi_mega_menu_suggestions', $jobs);
        self::assertArrayNotHasKey('hryvinskyi_mega_menu_check_addresses', $jobs);
        foreach (array_keys($jobs) as $name) {
            self::assertStringStartsWith('hryvinskyi_mega_menu_', (string)$name);
        }
    }
}
