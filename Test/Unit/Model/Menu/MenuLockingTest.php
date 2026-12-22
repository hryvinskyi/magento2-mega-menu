<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\Management\DeleteMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\PlaceMenu;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDeletionInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacement;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacingInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Version\ClosedRequests;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PlacementFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use PHPUnit\Framework\TestCase;

/**
 * Two changes of one menu wait for each other: placing and deleting hold the menu's row from inside their
 * transaction before they read what is live of it, so a publish that is still running finishes first and its
 * header is not freed behind its back
 */
class MenuLockingTest extends TestCase
{
    private const MENU = 7;
    private const STORE_VIEW = 1;
    private const ORDER = ['the transaction starts', 'the menu is held', 'what is live is read'];

    public function testPlacingAMenuHoldsItsRowBeforeItReadsWhatIsLive(): void
    {
        $steps = [];
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturnCallback(static function () use (&$steps): bool {
            $steps[] = 'the menu is held';

            return true;
        });
        $slots = $this->createStub(HeaderSlotsInterface::class);
        $slots->method('assign')->willReturn([self::STORE_VIEW]);
        $slots->method('free')->willReturn([]);

        $drafts = $this->createStub(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn((new MenuFactoryFake())->version(
            13,
            self::MENU,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            null,
            null,
            null,
            null,
            null,
            '2026-01-01 00:00:00',
            'admin',
            ''
        ));
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-04 10:00:00', new \DateTimeZone('UTC')));

        $placing = new PlaceMenu(
            $this->menus(),
            new MenuPlacement(new StoreViewsFake()),
            $locks,
            $this->live($steps),
            new Placing(
                $this->createStub(MenuPlacingInterface::class),
                new HeaderHandover(),
                $this->createStub(HeaderPlacementInterface::class),
                $slots
            ),
            new PlacementFactoryFake(),
            $drafts,
            $this->createStub(ScheduledStoreInterface::class),
            $this->createStub(ClosedRequests::class),
            $clock,
            $this->transaction($steps),
            $this->createStub(LiveChanges::class)
        );
        $placing->place(self::MENU, MenuInterface::PLACE_HEADER, [self::STORE_VIEW], 'admin');

        self::assertSame(self::ORDER, $steps);
    }

    public function testDeletingAMenuHoldsItsRowBeforeItReadsWhatIsLive(): void
    {
        $steps = [];
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturnCallback(static function () use (&$steps): bool {
            $steps[] = 'the menu is held';

            return true;
        });

        $deleting = new DeleteMenu(
            $locks,
            $this->createStub(MenuDeletionInterface::class),
            $this->live($steps),
            $this->createStub(HeaderPlacementInterface::class),
            $this->transaction($steps),
            $this->createStub(LiveChanges::class)
        );
        $deleting->delete(self::MENU);

        self::assertSame(self::ORDER, $steps);
    }

    /**
     * A menu published long ago, whose versions are read the moment the use case asks what is live
     *
     * @param list<string> $steps
     * @return CurrentRegular
     */
    private function live(array &$steps): CurrentRegular
    {
        $versions = $this->createStub(RegularStoreInterface::class);
        $versions->method('regularsOf')->willReturnCallback(static function () use (&$steps): array {
            $steps[] = 'what is live is read';

            return [(new MenuFactoryFake())->version(
                12,
                self::MENU,
                VersionInterface::KIND_REGULAR,
                1,
                '',
                null,
                null,
                '2026-01-01 00:00:00',
                null,
                null,
                '2026-01-01 00:00:00',
                'admin',
                ''
            )];
        });
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-04 10:00:00', new \DateTimeZone('UTC')));

        return new CurrentRegular($versions, new LiveVersionRule(), $clock);
    }

    /**
     * A transaction that notes when the work it is given starts
     *
     * @param list<string> $steps
     * @return TransactionInterface
     */
    private function transaction(array &$steps): TransactionInterface
    {
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static function (callable $work) use (&$steps): mixed {
            $steps[] = 'the transaction starts';

            return $work();
        });

        return $transaction;
    }

    private function menus(): MenuRepositoryInterface
    {
        $factory = new MenuFactoryFake();
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturn($factory->menu(
            self::MENU,
            'main-menu',
            'Main menu',
            MenuInterface::PLACE_HEADER,
            [self::STORE_VIEW],
            '2026-12-04 10:00:00',
            'admin'
        ));

        return $menus;
    }
}
