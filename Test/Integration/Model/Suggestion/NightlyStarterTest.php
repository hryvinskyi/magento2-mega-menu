<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\ShopStoreViewsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Seed\CatalogueSeed;
use Hryvinskyi\MegaMenu\Model\Suggestion\Nightly;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\Suggestions;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class NightlyStarterTest extends TestCase
{
    #[Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    public function testNightlyLeavesFailedStartersForManualRetryUntilTheSeedIsReplaced(): void
    {
        $seed = Objects::get(CatalogueSeed::class)->seed($this->createStub(NewMenuInterface::class));
        $menu = Menus::stored('nightly-starter', 'Catalogue', [1], $seed);
        $id = $menu->getId();
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('getList')->willReturn([$menu]);
        $nightly = Objects::create(Nightly::class, [
            'menus' => $menus, 'stores' => $this->createStub(ShopStoreViewsInterface::class),
        ]);
        $pool = $this->createStub(ProviderPoolInterface::class);
        $pool->method('available')->willReturn($this->createStub(ProviderInterface::class));
        $service = Objects::create(Suggestions::class, ['providers' => $pool]);
        $service->request($id, true);
        $queue = Objects::get(Queue::class);
        $claim = $queue->claim($id, 1);
        self::assertNotNull($claim);
        $queue->finish($claim, null);

        $nightly->execute();
        $failed = $service->review($id, 1);
        self::assertSame(['failed', true], [$failed['state'], $failed['initial']]);
        $this->assertNoWorkQueued($queue, $id);

        Menus::versions()->saveDraft($id, Menus::content($seed, Menus::design(['hl' => '#7a4b1f'])), 'editor');
        $nightly->execute();
        $stale = $service->review($id, 1);
        self::assertSame(['stale', true], [$stale['state'], $stale['initial']]);
        $this->assertNoWorkQueued($queue, $id);
        $service->refresh($id, 1, $stale['initial']);
        $retry = $queue->claim($id, 1);
        self::assertNotNull($retry);
        self::assertTrue($retry['job']['initial']);
        $queue->finish($retry, null);

        Menus::versions()->saveDraft($id, Menus::content(Menus::tree(['custom'])), 'editor');
        $nightly->execute();
        $ordinary = $service->review($id, 1);
        self::assertSame(['queued', false], [$ordinary['state'], $ordinary['initial']]);
    }

    private function assertNoWorkQueued(Queue $queue, int $menu): void
    {
        self::assertNull($queue->claim($menu, 1));
    }
}
