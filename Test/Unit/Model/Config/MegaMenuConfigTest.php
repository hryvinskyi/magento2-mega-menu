<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Config;

use Hryvinskyi\MegaMenu\Model\Config\MegaMenuConfig;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The reader never hands the script a hover delay it cannot use, whatever the configuration holds
 */
class MegaMenuConfigTest extends TestCase
{
    /**
     * @return array<string, array{string, int}>
     */
    public static function delays(): array
    {
        return [
            'no delay' => ['0', 0],
            'the longest delay' => ['1000', 1000],
            'below the range' => ['-1', 0],
            'above the range' => ['1001', 1000],
        ];
    }

    #[DataProvider('delays')]
    public function testTheHoverDelayOfAStoreViewIsKeptBetweenNoneAndOneSecond(string $stored, int $delay): void
    {
        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnMap([
            [MenuScriptInterface::XML_PATH_HOVER_DELAY, ScopeInterface::SCOPE_STORE, 4, $stored],
        ]);

        self::assertSame($delay, (new MegaMenuConfig($scopeConfig))->getHoverDelay(4));
    }
}
