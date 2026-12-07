<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Log;

use Hryvinskyi\MegaMenu\Model\Log\MenuLogInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\TestFramework\Fixture\Config;
use PHPUnit\Framework\TestCase;

/**
 * The module writes its own log, and only while the shop's setting asks for it
 */
class MenuLogTest extends TestCase
{
    private const FILE = BP . '/var/log/mega_menu.log';

    #[Config('hryvinskyi_mega_menu/developer/log', '1')]
    public function testARecordIsALineOfTheModulesLogWhileTheSettingIsOn(): void
    {
        $marker = uniqid('mega-menu-test-on-', true);

        Objects::get(MenuLogInterface::class)->record($marker, ['menu_id' => 7]);

        self::assertStringContainsString($marker, $this->log());
    }

    #[Config('hryvinskyi_mega_menu/developer/log', '0')]
    public function testNothingIsWrittenWhileTheSettingIsOff(): void
    {
        $marker = uniqid('mega-menu-test-off-', true);

        Objects::get(MenuLogInterface::class)->record($marker, ['menu_id' => 7]);

        self::assertStringNotContainsString($marker, $this->log());
    }

    private function log(): string
    {
        return is_file(self::FILE) ? (string)file_get_contents(self::FILE) : '';
    }
}
