<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacement;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacingInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Menu\Placing;
use Hryvinskyi\MegaMenu\Model\Version\ClosedRequests;
use Hryvinskyi\MegaMenu\Model\Version\DraftSaving;
use Hryvinskyi\MegaMenu\Model\Version\DraftContent;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PlacementFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu's draft is replaced, its tree with its Design and its placement, only by a save made against the revision
 * the draft holds now
 *
 * Two people editing one menu each read a revision with the tree; the one whose revision the draft no longer holds
 * is refused and nothing of theirs is stored, so neither of them overwrites the other without being told. A save
 * that names no revision replaces the draft whatever it holds, which is how the shop's own work saves one. A
 * placement the menu cannot have is refused with the path of the value, and a menu never published, which has
 * nothing live to protect, is placed at once.
 */
class DraftSavingTest extends TestCase
{
    private const MENU = 7;
    private const STORE_VIEW = 1;
    private const SAVED_AT = '2026-12-07 10:00:00';

    /**
     * @return array<string, array{int|null, int|null}>
     */
    public static function acceptedSaves(): array
    {
        return [
            'the revision the draft holds' => [3, null],
            'no revision at all' => [null, null],
            'a published version put back names the version it came from' => [3, 13],
        ];
    }

    #[DataProvider('acceptedSaves')]
    public function testAnAcceptedSaveStoresTheTreeTheDesignAndThePlacementAndLeavesTheDraftOneRevisionOn(
        ?int $revision,
        ?int $restoredFrom
    ): void {
        $placement = (new PlacementFactoryFake())->create(MenuInterface::PLACE_MANUAL, [self::STORE_VIEW]);
        $content = $this->content($placement);
        $drafts = $this->createMock(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturnOnConsecutiveCalls(self::aDraft(3), self::aDraft(4));
        $drafts->expects(self::once())->method('replaceDraft')
            ->with(
                self::MENU,
                F::parser()->print($content->getTree()),
                $content->getDesign(),
                self::SAVED_AT,
                'anna',
                4,
                $placement,
                $restoredFrom
            );
        $stamps = $this->createMock(MenuStampInterface::class);
        $stamps->expects(self::once())->method('touch')->with(self::MENU, 'anna');

        $saved = $this->saving($drafts, true, $stamps)
            ->save(self::MENU, $content, 'anna', $revision, $restoredFrom);

        self::assertSame(4, $saved->getRevision());
    }

    /**
     * @return array<string, array{class-string<\Throwable>, bool, VersionInterface|null, int}>
     */
    public static function refusedSaves(): array
    {
        return [
            'a revision the draft no longer holds' => [StaleDraftException::class, true, self::aDraft(3), 2],
            'a menu that is gone' => [NoSuchEntityException::class, false, null, 3],
            'a menu with no draft' => [NoSuchEntityException::class, true, null, 3],
        ];
    }

    /**
     * @param class-string<\Throwable> $refusal
     */
    #[DataProvider('refusedSaves')]
    public function testARefusedSaveStoresNothingAndLeavesTheMenuUntouched(
        string $refusal,
        bool $menuFound,
        ?VersionInterface $draft,
        int $revision
    ): void {
        $drafts = $this->createMock(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn($draft);
        $drafts->expects(self::never())->method('replaceDraft');
        $stamps = $this->createMock(MenuStampInterface::class);
        $stamps->expects(self::never())->method('touch');

        $this->expectException($refusal);

        $this->saving($drafts, $menuFound, $stamps)->save(self::MENU, $this->content(), 'anna', $revision);
    }

    /**
     * @return array<string, array{string, list<int>, MenuRefusal, string}>
     */
    public static function refusedPlacements(): array
    {
        return [
            'a place neither the header nor by hand' => ['footer', [self::STORE_VIEW], MenuRefusal::UnknownPlace,
                'placement.place'],
            'a store view the shop does not have' => [MenuInterface::PLACE_HEADER, [self::STORE_VIEW, 99],
                MenuRefusal::UnknownStoreView, 'placement.stores'],
            'the header with no store view' => [MenuInterface::PLACE_HEADER, [], MenuRefusal::NoStoreView,
                'placement.stores'],
        ];
    }

    /**
     * @param list<int> $storeIds
     */
    #[DataProvider('refusedPlacements')]
    public function testAPlacementTheMenuCannotHaveIsRefusedWithThePathOfTheValueAndNothingIsStored(
        string $place,
        array $storeIds,
        MenuRefusal $reason,
        string $path
    ): void {
        $drafts = $this->createMock(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn(self::aDraft(3));
        $drafts->expects(self::never())->method('replaceDraft');
        $stamps = $this->createMock(MenuStampInterface::class);
        $stamps->expects(self::never())->method('touch');
        $placing = $this->createMock(MenuPlacingInterface::class);
        $placing->expects(self::never())->method('place');

        try {
            $this->saving($drafts, true, $stamps, $placing)->save(
                self::MENU,
                $this->content((new PlacementFactoryFake())->create($place, $storeIds)),
                'anna',
                3
            );
            self::fail('The placement was saved.');
        } catch (MenuRefusedException $refusal) {
            self::assertSame([$reason, $path], [$refusal->getReason(), $refusal->getPath()]);
        }
    }

    /**
     * @return array<string, array{bool, bool, list<array{int, string, list<int>, string}>}>
     */
    public static function placings(): array
    {
        $placed = [[self::MENU, MenuInterface::PLACE_MANUAL, [self::STORE_VIEW], 'anna']];

        return [
            'a placement saved for a menu never published places the menu at once' => [true, false, $placed],
            'a placement saved for a menu once published waits for publishing' => [true, true, []],
            'a save with no placement leaves a menu never published where it is' => [false, false, []],
        ];
    }

    /**
     * @param list<array{int, string, list<int>, string}> $placed
     */
    #[DataProvider('placings')]
    public function testOnlyAMenuNeverPublishedIsPlacedAtOnceWhereItsSavedDraftPlacesIt(
        bool $placementSent,
        bool $published,
        array $placed
    ): void {
        $drafts = $this->createStub(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn(self::aDraft(3));
        $placing = $this->createStub(MenuPlacingInterface::class);
        $calls = [];
        $placing->method('place')->willReturnCallback(
            static function (int $menuId, string $place, array $storeIds, string $actor) use (&$calls): void {
                $calls[] = [$menuId, $place, $storeIds, $actor];
            }
        );
        $placement = $placementSent
            ? (new PlacementFactoryFake())->create(MenuInterface::PLACE_MANUAL, [self::STORE_VIEW])
            : null;

        $this->saving($drafts, true, $this->createStub(MenuStampInterface::class), $placing, $published)
            ->save(self::MENU, $this->content($placement), 'anna', 3);

        self::assertSame($placed, $calls);
    }

    /**
     * The draft saving over the stores a test gives it, with the real printer and a clock that stands still, in a
     * shop with store view 1
     *
     * @param DraftStoreInterface $drafts
     * @param bool $menuFound Whether the menu's row is there to lock
     * @param MenuStampInterface $stamps
     * @param MenuPlacingInterface|null $placing Where the menu's own placement is written
     * @param bool $published Whether the menu has a regular version
     * @return DraftSaving
     */
    private function saving(
        DraftStoreInterface $drafts,
        bool $menuFound,
        MenuStampInterface $stamps,
        ?MenuPlacingInterface $placing = null,
        bool $published = false
    ): DraftSaving {
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn($menuFound);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable(self::SAVED_AT, new \DateTimeZone('UTC')));
        $regulars = $this->createStub(RegularStoreInterface::class);
        $regulars->method('regularsOf')->willReturn($published ? [self::aRegular()] : []);
        $slots = $this->createStub(HeaderSlotsInterface::class);
        $slots->method('assign')->willReturn([]);
        $slots->method('free')->willReturn([]);

        return new DraftSaving(
            new TransactionFake(),
            $locks,
            $drafts,
            $stamps,
            F::parser(),
            $clock,
            new MenuPlacement(new StoreViewsFake('de', 1, 'en_US', [self::STORE_VIEW])),
            $regulars,
            new Placing(
                $placing ?? $this->createStub(MenuPlacingInterface::class),
                new HeaderHandover(),
                $this->createStub(HeaderPlacementInterface::class),
                $slots
            ),
            $this->createStub(ClosedRequests::class)
        );
    }

    /**
     * What a save hands in: a tree with one item of the bar, in a Design of its own, and the placement given
     *
     * @param MenuPlacementInterface|null $placement
     * @return DraftContentInterface
     */
    private function content(?MenuPlacementInterface $placement = null): DraftContentInterface
    {
        return (new DraftContent())->withContent(
            F::parser()->parse(F::menu([F::item('i_a')])),
            WriteFixture::design(['hl' => '#7a4b1f']),
            $placement
        );
    }

    /**
     * The regular version of a menu published long ago
     *
     * @return VersionInterface
     */
    private static function aRegular(): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            11,
            self::MENU,
            VersionInterface::KIND_REGULAR,
            1,
            '',
            F::menu([F::item('i_a')]),
            null,
            '2026-01-01 00:00:00',
            null,
            null,
            '2026-01-01 00:00:00',
            'anna',
            ''
        );
    }

    /**
     * The draft of the menu, at a revision
     *
     * @param int $revision
     * @return VersionInterface
     */
    private static function aDraft(int $revision): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            12,
            self::MENU,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            F::menu([F::item('i_a')]),
            null,
            null,
            null,
            null,
            self::SAVED_AT,
            'anna',
            '',
            $revision
        );
    }
}
