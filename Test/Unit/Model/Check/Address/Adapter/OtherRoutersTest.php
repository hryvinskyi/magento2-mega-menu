<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\Adapter\OtherRouters;
use Magento\Framework\App\RouterList;
use Magento\Framework\ObjectManager\ConfigLoaderInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Only a visit can tell about a path while the storefront has a router of its own kind, whose pages no lookup knows
 */
class OtherRoutersTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, bool}> The configuration of the storefront, and whether a
     *     path is left to a visit
     */
    public static function configurations(): array
    {
        $own = ['standard' => ['class' => 'Base', 'disable' => false]];
        $blog = $own + ['blog' => ['class' => 'Blog', 'disable' => false]];
        $off = $own + ['blog' => ['class' => 'Blog', 'disable' => true]];

        return [
            'only the routers whose pages are looked up' => [self::read($own), false],
            'another router' => [self::read($blog), true],
            'another router that is switched off' => [self::read($off), false],
            'compiled, only the known routers' => [self::compiled($own), false],
            'compiled, another router' => [self::compiled($blog), true],
            'a configuration in a form that cannot be read' => [['arguments' => []], true],
        ];
    }

    /**
     * @param array<string, mixed> $configuration
     * @param bool $undecided
     * @return void
     */
    #[DataProvider('configurations')]
    public function testARouterWhosePagesNobodyKnowsLeavesEveryPathToAVisit(array $configuration, bool $undecided): void
    {
        $loader = $this->createMock(ConfigLoaderInterface::class);
        $loader->method('load')->with('frontend')->willReturn($configuration);

        self::assertSame(
            $undecided ? ['blog/first', 'about'] : [],
            (new OtherRouters($loader, ['standard' => true]))->among(1, ['blog/first', 'about'])
        );
    }

    /**
     * @param array<string, mixed> $routers
     * @return array<string, mixed>
     */
    private static function read(array $routers): array
    {
        return [RouterList::class => ['arguments' => ['routerList' => $routers]]];
    }

    /**
     * @param array<string, mixed> $routers
     * @return array<string, mixed>
     */
    private static function compiled(array $routers): array
    {
        return ['arguments' => [RouterList::class => ['routerList' => ['_v_' => $routers]]]];
    }
}
