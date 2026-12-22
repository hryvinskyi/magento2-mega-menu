<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write\LiveChange;

use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Write\LiveChange\WriteServedStoreViews;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuWritingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StaleMarksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * A menu published or placed is written for every store view it serves and every store view it has a written menu
 * for, leaving the pages already purged for the change as they are; what could not be written is left marked for the
 * next scheduled pass
 */
class WriteServedStoreViewsTest extends TestCase
{
    private const NO_LONGER_SERVED = 3;

    public function testTheMenuIsWrittenWhereItIsServedAndWhereItWasWrittenBefore(): void
    {
        $store = new WrittenStoreFake();
        $store->save(
            (new WrittenFactoryFake())
                ->head(7, self::NO_LONGER_SERVED, 'main-menu', 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            [],
            null,
            '2026-12-01 10:00:00'
        );
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturn(F::menu());
        $writing = new MenuWritingFake();
        $marks = new StaleMarksFake();

        (new WriteServedStoreViews($menus, $store, new MenuCacheTags(), $writing, new LoggerFake(), $marks))
            ->react(7, 'placed', [F::STORE]);

        self::assertSame(
            [
                [[
                    'menuId' => 7,
                    'storeIds' => [F::STORE, self::NO_LONGER_SERVED],
                    'reason' => 'placed',
                    'purgedAlready' => ['mgm_h_1'],
                ]],
                [],
            ],
            [$writing->writes, $marks->marks]
        );
    }

    public function testAPlanChangedOnALiveMenuIsWrittenForAReasonOfItsOwnSoItIsNotTakenForASwitch(): void
    {
        $writing = new MenuWritingFake();

        (new WriteServedStoreViews(
            $this->menus(),
            new WrittenStoreFake(),
            new MenuCacheTags(),
            $writing,
            new LoggerFake(),
            new StaleMarksFake(),
            MenuWritingInterface::PLANNED
        ))->react(7, MenuWritingInterface::SWITCHED, []);

        self::assertSame(['planned'], array_column($writing->writes, 'reason'));
    }

    public function testAStoreViewWhoseWriteFailsIsLoggedAndMarkedForTheNextPassAndTheOthersAreStillWritten(): void
    {
        $store = $this->storeWithARowFor(self::NO_LONGER_SERVED);
        $failure = new \RuntimeException('The database went away.');
        $writing = new MenuWritingFake(static function (int $menuId, int $storeId) use ($failure): void {
            if ($storeId === F::STORE) {
                throw $failure;
            }
        });
        $logger = new LoggerFake();
        $marks = new StaleMarksFake();

        (new WriteServedStoreViews($this->menus(), $store, new MenuCacheTags(), $writing, $logger, $marks))
            ->react(7, 'published', []);

        self::assertSame(
            [
                [self::NO_LONGER_SERVED],
                [['error', ['menu_id' => 7, 'store_id' => F::STORE, 'exception' => $failure]]],
                ['catalogue' => 1],
            ],
            [$writing->written, self::errors($logger), $marks->marks]
        );
    }

    public function testAMenuThatCannotBeReadWhenItsChangeIsFollowedIsLoggedAndMarkedAndNothingIsWritten(): void
    {
        $failure = new NoSuchEntityException(__('No menu has the id 7.'));
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willThrowException($failure);
        $writing = new MenuWritingFake();
        $logger = new LoggerFake();
        $marks = new StaleMarksFake();

        (new WriteServedStoreViews($menus, new WrittenStoreFake(), new MenuCacheTags(), $writing, $logger, $marks))
            ->react(7, 'published', [F::STORE]);

        self::assertSame(
            [[], [['error', ['menu_id' => 7, 'store_ids' => [F::STORE], 'exception' => $failure]]], ['catalogue' => 1]],
            [$writing->writes, self::errors($logger), $marks->marks]
        );
    }

    private function storeWithARowFor(int $storeId): WrittenStoreFake
    {
        $store = new WrittenStoreFake();
        $store->save(
            (new WrittenFactoryFake())
                ->head(7, $storeId, 'main-menu', 'rev', 'bar', 'subs', [], false, false, [], [], '', ''),
            '{}',
            [],
            null,
            '2026-12-01 10:00:00'
        );

        return $store;
    }

    private function menus(): MenuRepositoryInterface
    {
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturn(F::menu());

        return $menus;
    }

    /**
     * @return list<array{mixed, array<array-key, mixed>}>
     */
    private static function errors(LoggerFake $logger): array
    {
        return array_map(
            static fn (array $entry): array => [$entry['level'], $entry['context']],
            $logger->entries
        );
    }
}
