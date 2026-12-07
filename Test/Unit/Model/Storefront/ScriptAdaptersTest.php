<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenu\Model\Storefront\ScriptAdapters;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuScriptInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdapterInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The script that runs a store view's menu is the one the settings name; "what the theme uses" is its family's
 */
class ScriptAdaptersTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null, string|null}>
     */
    public static function settings(): array
    {
        return [
            'what the theme uses, for a theme of a family' => ['auto', 'b', 'b'],
            'what the theme uses, for a theme of no family' => ['auto', null, null],
            'an adapter named by the settings, whatever the family' => ['a', 'b', 'a'],
            'an adapter nobody registered' => ['c', 'b', null],
        ];
    }

    #[DataProvider('settings')]
    public function testTheAdapterOfAStoreView(string $setting, ?string $familyAdapter, ?string $expected): void
    {
        $config = $this->createStub(MenuScriptInterface::class);
        $config->method('getAdapter')->willReturnMap([[3, $setting]]);
        $family = null;
        if ($familyAdapter !== null) {
            $family = $this->createStub(ThemeFamilyInterface::class);
            $family->method('getDefaultAdapter')->willReturn($familyAdapter);
        }
        $families = $this->createStub(ThemeFamiliesInterface::class);
        $families->method('ofStore')->willReturnMap([[3, $family]]);

        $adapter = (new ScriptAdapters($config, $families, [$this->adapter('a'), $this->adapter('b')]))->ofStore(3);

        self::assertSame($expected, $adapter?->getCode());
    }

    private function adapter(string $code): ScriptAdapterInterface
    {
        $adapter = $this->createStub(ScriptAdapterInterface::class);
        $adapter->method('getCode')->willReturn($code);

        return $adapter;
    }
}
