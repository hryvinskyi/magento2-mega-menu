<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\PublishRefusedException;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishRefusal;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishingScheduleInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\PublishTime;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Magento\Framework\App\ResourceConnection;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Publishing a menu's draft at a set time through the contract, over the real tables: what is stored, when it takes
 * effect, what is refused, and the one publish a menu may have waiting
 */
#[DbIsolation(true)]
class ScheduledPublishingTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const BERLIN = 'Europe/Berlin';
    private const AT = '2030-06-01 10:00:00';

    protected function tearDown(): void
    {
        ScheduledJobs::restoreClock();
    }

    public function testAPublishSetForATimeIsKeptInUtcAndTakesEffectAtThatTimeAndNotBefore(): void
    {
        $menu = $this->publishedWithAChangedDraft();

        $scheduled = $this->schedule()->publishAt(
            $menu->getId(),
            new \DateTimeImmutable('2030-06-01 12:00:00', new \DateTimeZone(self::BERLIN)),
            'admin',
            'Summer'
        );
        $before = Menus::versions()->regularInEffect($menu->getId())?->getNumber();
        $waiting = $this->schedule()->pendingOf($menu->getId())?->getId();
        ScheduledJobs::at(self::AT);
        $from = Objects::create(CurrentRegular::class)->of($menu->getId())?->getNumber();

        self::assertSame(
            [
                [2, self::AT, ['i_home', 'i_sale'], 'Summer'],
                [$scheduled->getId(), null],
                [1, 2],
                [self::DEFAULT_STORE_VIEW => self::AT],
            ],
            [
                [
                    $scheduled->getNumber(),
                    $scheduled->getLiveFrom(),
                    $scheduled->getTree()?->getIds(),
                    $scheduled->getNote(),
                ],
                [$waiting, $this->schedule()->pendingOf($menu->getId())?->getId()],
                [$before, $from],
                $this->nextChanges($menu->getId()),
            ]
        );
    }

    /**
     * @return array<string, array{string, bool, PublishRefusal}>
     */
    public static function refusals(): array
    {
        return [
            'a time that is not after now' => ['2000-01-01 00:00:00', true, PublishRefusal::TimeNotAhead],
            'a draft that changes nothing' => [self::AT, false, PublishRefusal::NothingToPublish],
        ];
    }

    #[DataProvider('refusals')]
    public function testAPublishSetForATimeIsRefusedWithItsReasonAndNothingIsStored(
        string $at,
        bool $draftChanged,
        PublishRefusal $reason
    ): void {
        $menu = $draftChanged ? $this->publishedWithAChangedDraft() : $this->published();

        try {
            $this->schedule()->publishAt($menu->getId(), $this->utc($at), 'admin', '');
            self::fail('A publish that should be refused was set.');
        } catch (PublishRefusedException $refusal) {
            self::assertSame(
                [$reason, null, [1]],
                [$refusal->getReason(), $this->schedule()->pendingOf($menu->getId()), $this->numbersOf($menu->getId())]
            );
        }
    }

    public function testASecondPublishSetForATimeTakesThePlaceOfTheOneWaiting(): void
    {
        $menu = $this->publishedWithAChangedDraft();

        $this->schedule()->publishAt($menu->getId(), $this->utc('2030-05-01 10:00:00'), 'admin', 'First');
        $second = $this->schedule()->publishAt($menu->getId(), $this->utc(self::AT), 'admin', 'Second');

        self::assertSame(
            [[1, 2], [$second->getId(), self::AT, 'Second']],
            [
                $this->numbersOf($menu->getId()),
                [
                    $this->schedule()->pendingOf($menu->getId())?->getId(),
                    $this->schedule()->pendingOf($menu->getId())?->getLiveFrom(),
                    $this->schedule()->pendingOf($menu->getId())?->getNote(),
                ],
            ]
        );
    }

    public function testCancellingTakesTheWaitingPublishAwayAndLeavesThePublishedVersions(): void
    {
        $menu = $this->publishedWithAChangedDraft();
        $this->schedule()->publishAt($menu->getId(), $this->utc(self::AT), 'admin', '');

        $this->schedule()->cancel($menu->getId(), 'admin');

        self::assertSame(
            [null, [1], [self::DEFAULT_STORE_VIEW => null]],
            [
                $this->schedule()->pendingOf($menu->getId()),
                $this->numbersOf($menu->getId()),
                $this->nextChanges($menu->getId()),
            ]
        );
    }

    public function testATimeReachedWhileWaitingForTheMenuLockCannotReplaceTheWaitingPublish(): void
    {
        $id = $this->publishedWithAChangedDraft()->getId();
        $waiting = $this->schedule()->publishAt($id, $this->utc('2030-06-01 11:00:00'), 'admin');
        $now = $this->utc('2030-06-01 09:59:59');
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturnCallback(static function () use (&$now): \DateTimeImmutable {
            return $now;
        });
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturnCallback(function (int $menuId) use (&$now): bool {
            $now = $this->utc(self::AT);

            return Objects::get(MenuLockInterface::class)->lock($menuId);
        });
        $schedule = Objects::create(PublishingScheduleInterface::class, [
            'menuLocks' => $locks,
            'clock' => $clock,
            'time' => new PublishTime($clock),
        ]);

        try {
            $schedule->publishAt($id, $this->utc(self::AT), 'admin');
            self::fail('The requested start was no longer ahead when the menu was locked.');
        } catch (PublishRefusedException $refusal) {
            self::assertSame(PublishRefusal::TimeNotAhead, $refusal->getReason());
            self::assertSame($waiting->getId(), $schedule->pendingOf($id)?->getId());
        }
    }

    public function testCancellingAtTheStartLeavesThePublicationForTheMinuteJob(): void
    {
        $id = $this->publishedWithAChangedDraft()->getId();
        $due = $this->schedule()->publishAt($id, $this->utc(self::AT), 'admin');
        ScheduledJobs::at(self::AT);

        $this->schedule()->cancel($id, 'admin');
        ScheduledJobs::tick();

        self::assertSame(
            [$due->getId(), [self::DEFAULT_STORE_VIEW => null]],
            [Objects::create(CurrentRegular::class)->of($id)?->getId(), $this->nextChanges($id)]
        );
    }

    public function testSchedulingAgainBeforeTheJobKeepsBothPublicationsAndOffersOnlyTheFutureOne(): void
    {
        $id = $this->publishedWithAChangedDraft()->getId();
        $due = $this->schedule()->publishAt($id, $this->utc(self::AT), 'admin');
        ScheduledJobs::at(self::AT);
        $later = '2030-06-01 11:00:00';
        Menus::versions()->saveDraft($id, Menus::content(Menus::tree(['i_new'])), 'admin');

        $future = $this->schedule()->publishAt($id, $this->utc($later), 'admin');
        $waiting = $this->schedule()->pendingOf($id)?->getId();
        ScheduledJobs::tick();

        self::assertSame(
            [$due->getId(), [$future->getId(), 3], [self::DEFAULT_STORE_VIEW => $later]],
            [
                Objects::create(CurrentRegular::class)->of($id)?->getId(),
                [$waiting, $future->getNumber()],
                $this->nextChanges($id),
            ]
        );
    }

    public function testTheNextScheduleCanChangeOnlyThePlacementOfTheVersionAlreadyInEffect(): void
    {
        $id = $this->published()->getId();
        $tree = Menus::tree(['i_home']);
        $manual = Menus::placement(MenuInterface::PLACE_MANUAL, [self::DEFAULT_STORE_VIEW]);
        $header = Menus::placement(MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW]);
        Menus::versions()->saveDraft($id, Menus::content($tree, null, $manual), 'admin');
        $this->schedule()->publishAt($id, $this->utc(self::AT), 'admin');
        ScheduledJobs::at(self::AT);
        $later = '2030-06-01 11:00:00';
        Menus::versions()->saveDraft($id, Menus::content($tree, null, $header), 'admin');

        $this->schedule()->publishAt($id, $this->utc($later), 'admin');
        ScheduledJobs::tick();
        $between = Menus::repository()->get($id)->getPlace();
        ScheduledJobs::at($later);
        ScheduledJobs::tick();

        self::assertSame(
            [MenuInterface::PLACE_MANUAL, MenuInterface::PLACE_HEADER],
            [$between, Menus::repository()->get($id)->getPlace()]
        );
    }

    public function testAMenuPlacedWhileAPublishWaitsStaysWhereItWasPlacedWhenThePublishIsApplied(): void
    {
        $id = $this->publishedWithAChangedDraft()->getId();
        $this->schedule()->publishAt($id, $this->utc(self::AT), 'admin');

        Objects::get(MenuManagementInterface::class)
            ->place($id, MenuInterface::PLACE_MANUAL, [self::DEFAULT_STORE_VIEW], 'console');
        ScheduledJobs::at(self::AT);
        ScheduledJobs::tick();

        self::assertSame(
            [2, MenuInterface::PLACE_MANUAL, null],
            [
                Objects::create(CurrentRegular::class)->of($id)?->getNumber(),
                Menus::repository()->get($id)->getPlace(),
                Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
            ]
        );
    }

    #[Config('hryvinskyi_mega_menu/versions/keep', 2)]
    public function testPublishingNowKeepsTheOverdueVersionInHistoryWithoutReplayingItsPlacement(): void
    {
        $id = $this->publishedWithAChangedDraft()->getId();
        $due = $this->schedule()->publishAt($id, $this->utc(self::AT), 'admin');
        ScheduledJobs::at('2030-06-01 10:00:01');
        Menus::versions()->saveDraft(
            $id,
            Menus::content(
                Menus::tree(['i_new']),
                null,
                Menus::placement(MenuInterface::PLACE_MANUAL, [self::DEFAULT_STORE_VIEW])
            ),
            'admin'
        );

        $published = Objects::create(PublishingInterface::class)->publish($id, 'admin');
        ScheduledJobs::tick();

        self::assertSame(
            [[2, 3], $due->getId(), 3, MenuInterface::PLACE_MANUAL, null],
            [
                $this->numbersOf($id),
                Menus::versionStore()->find($due->getId())?->getId(),
                $published->getNumber(),
                Menus::repository()->get($id)->getPlace(),
                Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
            ]
        );
    }

    /**
     * A header menu of the default store view, published once with one item, whose draft stays as it was published
     */
    private function published(): MenuInterface
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');

        return $menu;
    }

    /**
     * The published menu, its draft given a second item
     */
    private function publishedWithAChangedDraft(): MenuInterface
    {
        $menu = $this->published();
        Menus::versions()->saveDraft($menu->getId(), Menus::content(Menus::tree(['i_home', 'i_sale'])), 'admin');

        return $menu;
    }

    private function schedule(): PublishingScheduleInterface
    {
        return Objects::get(PublishingScheduleInterface::class);
    }

    private function utc(string $instant): \DateTimeImmutable
    {
        return new \DateTimeImmutable($instant, new \DateTimeZone('UTC'));
    }

    /**
     * @return list<int|null>
     */
    private function numbersOf(int $menuId): array
    {
        return array_map(
            static fn (VersionInterface $version): ?int => $version->getNumber(),
            Menus::versionStore()->regularsOf($menuId)
        );
    }

    /**
     * When each written menu of a menu next changes, by store view
     *
     * @return array<int, string|null>
     */
    private function nextChanges(int $menuId): array
    {
        $resource = Objects::get(ResourceConnection::class);
        $connection = $resource->getConnection();
        $next = [];
        foreach ($connection->fetchAll(
            $connection->select()
                ->from($resource->getTableName('hryvinskyi_mega_menu_written'), ['store_id', 'next_change_at'])
                ->where('menu_id = ?', $menuId)
                ->order('store_id')
        ) as $row) {
            self::assertIsArray($row);
            $nextChange = $row['next_change_at'];
            $storeId = $row['store_id'];
            self::assertTrue(is_numeric($storeId));
            $next[(int)$storeId] = is_string($nextChange) ? $nextChange : null;
        }

        return $next;
    }
}
