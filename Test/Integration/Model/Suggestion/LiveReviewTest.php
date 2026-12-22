<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPlacesInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReviewTextFixture;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

class LiveReviewTest extends TestCase
{
    #[DbIsolation(true)]
    public function testAnUndatedRegroupUsesTheRegularBaseAndDoesNotWriteAStorefrontMenu(): void
    {
        $menu = Menus::stored('live-review', 'Review', [1], Menus::tree(['draft']))->getId();
        $base = Menus::tree(['regular']);
        Menus::versionStore()->insertRegular(
            $menu,
            1,
            Menus::parser()->print($base),
            Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );
        $service = Objects::get(SuggestionsInterface::class);
        $service->request($menu);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($menu, 1);
        self::assertNotNull($claim);
        $queue->finish($claim, ['askedAt' => null, 'failed' => false, 'signals' => $claim['job']['signals'],
            'pending' => [['changes' => '[{"op":"set","id":"regular","t":{"*":"Season"}}]'] + ReviewTextFixture::row(
                'regroup',
                'regroup',
                ['item' => 'Regular', 'way' => 'by season'],
                ['searches' => 0, 'categories' => 2, 'column' => 1, 'alone' => 1],
                ['terms' => [], 'titles' => ['Summer', 'Winter'], 'members' => ['Hats', 'Gloves']],
                proposed: 'Season'
            )]]);
        $review = $service->review($menu, 1);
        $version = $service->accept(
            $menu,
            1,
            $review['generation'],
            $review['revision'],
            $review['baseKey'],
            ['regroup'],
            'editor'
        );
        $tree = Objects::get(TreeChangesInterface::class)->apply($base, Menus::versions()->get($version)->getChanges());
        self::assertSame('Season', $tree->find('regular')?->getValues()->texts('t')['*'] ?? null);
        self::assertSame([], Objects::get(WrittenPlacesInterface::class)->storeIdsOf($menu));
    }
}
