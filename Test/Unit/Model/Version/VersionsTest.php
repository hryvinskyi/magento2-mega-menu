<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenu\Model\Version\CampaignWrites;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftSaving;
use Hryvinskyi\MegaMenu\Model\Version\UnpublishedChanges;
use Hryvinskyi\MegaMenu\Model\Version\Versions;
use Hryvinskyi\MegaMenu\Model\Version\CampaignStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Magento\Framework\Exception\InputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A campaign runs for a period the calendar has that ends after it starts, is named the way a menu is named, holds
 * only changes the tree can read back, and reaches the storefront as soon as it is saved or deleted
 */
class VersionsTest extends TestCase
{
    private const MENU = 7;
    private const CAMPAIGN = 31;
    private const NAME = 'Black Friday';
    private const STARTS = '2026-11-27 00:00:00';
    private const ENDS = '2026-12-05 00:00:00';

    /**
     * @return array<string, array{class-string<\Throwable>, string|null, string|null, string, list<ChangeInterface>}>
     */
    public static function refusedCampaigns(): array
    {
        $move = F::parser()->parseChanges('[{"op":"move","id":"i_a","to":0}]');
        $factory = new TreeFactoryFake();

        return [
            'an end at the start' => [
                InputException::class,
                '2026-11-27 00:00:00',
                '2026-11-27 00:00:00',
                self::NAME,
                $move,
            ],
            'an end before the start' => [
                InputException::class,
                '2026-11-27 00:00:00',
                '2026-11-26 23:59:59',
                self::NAME,
                $move,
            ],
            'a start without an end' => [
                InputException::class,
                self::STARTS,
                null,
                self::NAME,
                $move,
            ],
            'a start no calendar and no clock have' => [
                InputException::class,
                '2026-02-31 25:61:61',
                self::ENDS,
                self::NAME,
                $move,
            ],
            'an end with a newline after it' => [
                InputException::class,
                self::STARTS,
                self::ENDS . "\n",
                self::NAME,
                $move,
            ],
            'a name of nothing but spaces' => [
                InputException::class,
                self::STARTS,
                self::ENDS,
                '   ',
                $move,
            ],
            'a name longer than a name may be' => [
                InputException::class,
                self::STARTS,
                self::ENDS,
                str_repeat('a', MenuName::MAX_LENGTH + 1),
                $move,
            ],
            'a change that does not parse' => [
                InvalidTreeException::class,
                self::STARTS,
                self::ENDS,
                self::NAME,
                [$factory->change('grow', 'i_a', $factory->emptyValues())],
            ],
        ];
    }

    /**
     * @param class-string<\Throwable> $refusal
     * @param list<ChangeInterface> $changes
     */
    #[DataProvider('refusedCampaigns')]
    public function testACampaignIsRefusedAndNothingIsStored(
        string $refusal,
        ?string $startsAt,
        ?string $endsAt,
        string $name,
        array $changes
    ): void {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::never())->method('insertCampaign');
        $campaigns->expects(self::never())->method('updateCampaign');

        $this->expectException($refusal);

        $this->versions($campaigns)->saveCampaign(self::MENU, $name, $changes, $startsAt, $endsAt, 'admin');
    }

    public function testACampaignEndingAfterItsStartIsStoredWithItsChanges(): void
    {
        $changes = '[{"op":"move","id":"i_a","to":0}]';
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('insertCampaign')
            ->with(
                self::MENU,
                self::NAME,
                $changes,
                '2026-11-27 00:00:00',
                '2026-11-27 00:00:01',
                '2026-11-20 10:00:00',
                'admin'
            )
            ->willReturn(self::CAMPAIGN);
        $lookup = $this->createStub(VersionLookupInterface::class);
        $lookup->method('find')->willReturnMap([[self::CAMPAIGN, $this->campaign(self::CAMPAIGN)]]);

        $campaign = $this->versions($campaigns, $lookup)->saveCampaign(
            self::MENU,
            self::NAME,
            F::parser()->parseChanges($changes),
            '2026-11-27 00:00:00',
            '2026-11-27 00:00:01',
            'admin'
        );

        self::assertSame(self::CAMPAIGN, $campaign->getId());
    }

    public function testACampaignWithoutDatesIsStoredWithoutThem(): void
    {
        $changes = '[{"op":"move","id":"i_a","to":0}]';
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('insertCampaign')
            ->with(self::MENU, self::NAME, $changes, null, null, '2026-11-20 10:00:00', 'admin')
            ->willReturn(self::CAMPAIGN);
        $lookup = $this->createStub(VersionLookupInterface::class);
        $lookup->method('find')->willReturnMap([[self::CAMPAIGN, $this->campaign(self::CAMPAIGN)]]);

        $this->versions($campaigns, $lookup)->saveCampaign(
            self::MENU,
            self::NAME,
            F::parser()->parseChanges($changes),
            null,
            null,
            'admin'
        );
    }

    /**
     * @return array<string, array{bool, list<array{int, string, list<int>}>}>
     */
    public static function liveStates(): array
    {
        return [
            'a menu that is live' => [true, [[self::MENU, MenuWritingInterface::SWITCHED, []]]],
            'a menu that is not live' => [false, []],
        ];
    }

    /**
     * @param list<array{int, string, list<int>}> $announced
     */
    #[DataProvider('liveStates')]
    public function testSavingACampaignAnnouncesThatWhatIsLiveChangedOnlyForALiveMenu(
        bool $live,
        array $announced
    ): void {
        $regulars = $this->createStub(RegularStoreInterface::class);
        $regulars->method('regularsOf')->willReturn($live ? [$this->regular()] : []);
        $campaigns = $this->createStub(CampaignStoreInterface::class);
        $campaigns->method('insertCampaign')->willReturn(self::CAMPAIGN);
        $lookup = $this->createStub(VersionLookupInterface::class);
        $lookup->method('find')->willReturnMap([[self::CAMPAIGN, $this->campaign(self::CAMPAIGN)]]);
        $told = [];

        $this->versions($campaigns, $lookup, $regulars, $this->recording($told))->saveCampaign(
            self::MENU,
            self::NAME,
            F::parser()->parseChanges('[{"op":"move","id":"i_a","to":0}]'),
            self::STARTS,
            self::ENDS,
            'admin'
        );

        self::assertSame($announced, $told);
    }

    /**
     * @return array<string, array{bool, bool, list<array{int, string, list<int>}>}>
     */
    public static function deletedCampaigns(): array
    {
        return [
            'a campaign of a menu that is live' => [true, true, [[self::MENU, MenuWritingInterface::SWITCHED, []]]],
            'a campaign of a menu that is not live' => [true, false, []],
            'a campaign that is gone already' => [false, true, []],
        ];
    }

    /**
     * @param list<array{int, string, list<int>}> $announced
     */
    #[DataProvider('deletedCampaigns')]
    public function testDeletingACampaignAnnouncesThatWhatIsLiveChangedOnlyForALiveMenuItBelongsTo(
        bool $found,
        bool $live,
        array $announced
    ): void {
        $regulars = $this->createStub(RegularStoreInterface::class);
        $regulars->method('regularsOf')->willReturn($live ? [$this->regular()] : []);
        $lookup = $this->createStub(VersionLookupInterface::class);
        $lookup->method('find')->willReturn($found ? $this->campaign(self::CAMPAIGN) : null);
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('deleteCampaign')->with(self::CAMPAIGN);
        $told = [];

        $this->versions($campaigns, $lookup, $regulars, $this->recording($told))->deleteCampaign(self::CAMPAIGN);

        self::assertSame($announced, $told);
    }

    public function testCreatingACampaignChecksTheUnpublishedDraftRevisionAfterTakingTheMenuLock(): void
    {
        $tree = F::parser()->parse(F::menu([F::item('i_a')]));
        $draft = $this->createStub(VersionInterface::class);
        $draft->method('getTree')->willReturn($tree);
        $draft->method('getMenuId')->willReturn(self::MENU);
        $draft->method('getKind')->willReturn(VersionInterface::KIND_DRAFT);
        $revision = 1;
        $draft->method('getRevision')->willReturnCallback(static function () use (&$revision): int {
            return $revision;
        });
        $drafts = $this->createStub(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn($draft);
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturnCallback(static function () use (&$revision): bool {
            ++$revision;
            return true;
        });
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::never())->method('insertCampaign');
        $versions = $this->versions($campaigns, locks: $locks, drafts: $drafts);
        $key = $versions->campaignBaseKey($draft);

        $this->expectException(StaleDraftException::class);
        $versions->saveCampaignTree(self::MENU, self::NAME, $tree, $key, null, null, 'anna', null, null);
    }

    public function testTheRegularVersionInEffectIsThePublishedOneAndAMenuNeverPublishedHasNone(): void
    {
        $published = $this->createStub(RegularStoreInterface::class);
        $published->method('regularsOf')->willReturn([$this->regular()]);
        $never = $this->createStub(RegularStoreInterface::class);
        $never->method('regularsOf')->willReturn([]);
        $campaigns = $this->createStub(CampaignStoreInterface::class);

        self::assertSame(
            [12, null],
            [
                $this->versions($campaigns, null, $published)->regularInEffect(self::MENU)?->getId(),
                $this->versions($campaigns, null, $never)->regularInEffect(self::MENU),
            ]
        );
    }

    /**
     * A live change that keeps what it was told instead of purging pages and firing the event
     *
     * @param list<array{int, string, list<int>}> $told
     * @return LiveChanges
     */
    private function recording(array &$told): LiveChanges
    {
        $changes = $this->createMock(LiveChanges::class);
        $changes->method('announce')->willReturnCallback(
            static function (int $menuId, string $reason, array $storeIds) use (&$told): void {
                $told[] = [$menuId, $reason, $storeIds];
            }
        );

        return $changes;
    }

    private function versions(
        CampaignStoreInterface $campaigns,
        ?VersionLookupInterface $lookup = null,
        ?RegularStoreInterface $regulars = null,
        ?LiveChanges $changes = null,
        ?MenuLockInterface $locks = null,
        ?DraftStoreInterface $drafts = null
    ): Versions {
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-11-20 10:00:00', new \DateTimeZone('UTC')));
        $lookup ??= $this->createStub(VersionLookupInterface::class);
        $regulars ??= $this->createStub(RegularStoreInterface::class);
        $current = new CurrentRegular($regulars, new LiveVersionRule(), $clock);
        if ($locks === null) {
            $locks = $this->createStub(MenuLockInterface::class);
            $locks->method('lock')->willReturn(true);
        }

        return new Versions(
            $lookup,
            $drafts ?? $this->createStub(DraftStoreInterface::class),
            new CampaignWrites(
                $campaigns,
                $lookup,
                new TransactionFake(),
                $locks,
                F::parser(),
                $clock,
                $current,
                $changes ?? $this->createStub(LiveChanges::class)
            ),
            $this->createStub(DraftSaving::class),
            $this->createStub(UnpublishedChanges::class),
            $current,
            new MenuName(),
            new Instant(),
            F::parser(),
            F::campaignChanges()
        );
    }

    private function campaign(int $id): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            $id,
            self::MENU,
            VersionInterface::KIND_CAMPAIGN,
            null,
            self::NAME,
            null,
            '[]',
            null,
            '2026-11-27 00:00:00',
            '2026-11-27 00:00:01',
            '2026-11-20 10:00:00',
            'admin',
            ''
        );
    }

    /**
     * The regular version a published menu has, in effect long before the clock of these tests
     *
     * @return VersionInterface
     */
    private function regular(): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            12,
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
            'admin',
            ''
        );
    }
}
