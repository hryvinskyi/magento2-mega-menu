<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Check;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Check\CheckSubjectFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuChecksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use PHPUnit\Framework\TestCase;

/**
 * The checks the engine ships run from the container's pool, in their order, each over its real collaborators, and
 * each says ok over a draft with nothing to find
 */
class ShippedChecksTest extends TestCase
{
    private const SHIPPED = [
        'outside_address',
        'switched_off',
        'without_products',
        'picture_without_alt',
        'untranslated_titles',
    ];

    public function testEveryShippedCheckRunsFromThePoolAndSaysOkOverADraftWithNothingToFind(): void
    {
        $subject = Objects::get(CheckSubjectFactoryInterface::class)
            ->create(1, Menus::content(Menus::tree(['i_home', 'i_sale'])), [1], str_repeat('0', 64));

        $shipped = array_values(array_filter(
            Objects::get(MenuChecksInterface::class)->run($subject),
            static fn (FindingInterface $finding): bool => in_array($finding->getCode(), self::SHIPPED, true)
        ));

        self::assertSame(
            array_map(static fn (string $code): array => [$code, 'ok'], self::SHIPPED),
            array_map(
                static fn (FindingInterface $finding): array => [$finding->getCode(), $finding->getTone()->value],
                $shipped
            )
        );
    }
}
