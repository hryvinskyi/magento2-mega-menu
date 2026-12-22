<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tick;

use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\Placement;
use Hryvinskyi\MegaMenu\Model\Tick\DuePublishes;
use Hryvinskyi\MegaMenu\Model\Version\PublicationOutboxInterface;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledGoingLive;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A later placement must still win when an earlier publication needs another pass.
 */
class DuePublishesTest extends TestCase
{
    /**
     * @return array<string, array{int, list<int>}>
     */
    public static function competingPlacements(): array
    {
        return [
            'another menu takes the first header and a second one' => [8, [2, 1]],
            'the same menu moves to a second header' => [7, [2]],
        ];
    }

    /**
     * @param int $nextMenu
     * @param list<int> $nextStores
     */
    #[DataProvider('competingPlacements')]
    public function testOnlyCompetingPlacementsWaitAndTheyRecoverInOrder(int $nextMenu, array $nextStores): void
    {
        $pending = [
            301 => $this->publication(301, 7, [1]),
            302 => $this->publication(302, $nextMenu, $nextStores),
            303 => $this->publication(303, 9, [2]),
            304 => $this->publication(304, 10, [3]),
            305 => $this->publication(305, 11, [1], MenuInterface::PLACE_MANUAL),
        ];
        $store = $this->createStub(ScheduledStoreInterface::class);
        $store->method('dueBy')->willReturnCallback(static function () use (&$pending): array {
            return array_values($pending);
        });
        $goingLive = $this->createStub(ScheduledGoingLive::class);
        $committed = [];
        $goingLive->method('apply')->willReturnCallback(
            static function (VersionInterface $due, string $now) use (&$pending, &$committed): bool {
                if ($due->getId() === 301 && $now === '2026-12-04 10:00:00') {
                    throw new \RuntimeException('The announcement could not be stored.');
                }
                // Only the earliest outstanding version of a menu can commit under its lock.
                if ($due->getId() === 302 && $due->getMenuId() === 7 && isset($pending[301])) {
                    return false;
                }
                $committed[] = $due->getId();
                unset($pending[$due->getId()]);

                return true;
            }
        );
        $outbox = $this->createStub(PublicationOutboxInterface::class);
        $outbox->method('pending')->willReturn([300 => ['menuId' => 6, 'storeIds' => [1]]], []);
        $changes = $this->createMock(LiveChanges::class);
        $changes->expects(self::once())->method('announce')->with(6, 'published', [1]);
        $publishes = new DuePublishes($store, $goingLive, new LoggerFake(), $outbox, $changes);

        self::assertSame([10, 11, 6], $publishes->apply('2026-12-04 10:00:00'));
        self::assertSame([304, 305], $committed);

        $publishes->apply('2026-12-04 10:01:00');
        self::assertSame([304, 305, 301, 302, 303], $committed);
    }

    /**
     * @param int $id
     * @param int $menuId
     * @param list<int> $stores
     * @param string $place
     * @return VersionInterface
     */
    private function publication(
        int $id,
        int $menuId,
        array $stores,
        string $place = MenuInterface::PLACE_HEADER
    ): VersionInterface {
        $placement = (new Placement())->withPlacement($place, $stores);
        $version = $this->createStub(VersionInterface::class);
        $version->method('getId')->willReturn($id);
        $version->method('getMenuId')->willReturn($menuId);
        $version->method('getPlacement')->willReturn($placement);
        $version->method('getUnappliedPlacement')->willReturn($placement);

        return $version;
    }
}
