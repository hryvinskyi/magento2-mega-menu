<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\CampaignStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\CampaignWrites;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftSaving;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionLifecycle;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\DraftContentFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\VersionRefusedException;
use Hryvinskyi\MegaMenuApi\Api\VersionRefusal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Ending a campaign hands back now, unscheduling keeps its changes without dates, running it again copies it without
 * dates, and restoring a regular version makes its tree and Design the draft's; each refuses what it cannot do. A
 * campaign keeps its note through all of them, and a restored draft keeps the number of the version it came from
 *
 * Only a campaign that runs now can be ended, and only a regular version can become the draft. A restore is a save
 * of the draft against the revision the person read, so of two people the second is refused as a draft save is.
 */
class VersionLifecycleTest extends TestCase
{
    private const MENU = 7;
    private const CAMPAIGN = 31;
    private const REGULAR = 12;
    private const REGULAR_NUMBER = 9;
    private const DRAFT = 5;
    private const NOW = '2026-12-04 10:00:00';
    private const STARTS = '2026-11-27 00:00:00';
    private const ENDS = '2026-12-27 00:00:00';
    private const CHANGES = '[{"op":"set","id":"i_a","t":{"*":"Black Friday"}}]';
    private const NOTE = 'Sale becomes Black Friday and moves to the front';

    /**
     * @return array<string, array{string, int, VersionRefusal, 3?: string}>
     */
    public static function refusals(): array
    {
        return [
            'ending a campaign that starts later' => ['endNow', self::CAMPAIGN, VersionRefusal::CampaignNotLive],
            'ending at takeover would leave an empty interval' => [
                'endNow', self::CAMPAIGN, VersionRefusal::CampaignNotLive, self::NOW,
            ],
            'restoring the draft' => ['restoreAsDraft', self::DRAFT, VersionRefusal::NotRegular],
            'restoring a campaign' => ['restoreAsDraft', self::CAMPAIGN, VersionRefusal::NotRegular],
        ];
    }

    #[DataProvider('refusals')]
    public function testWhatTheLifecycleCannotDoIsRefusedWithItsReasonAndNothingIsStored(
        string $action,
        int $versionId,
        VersionRefusal $reason,
        string $startsAt = '2026-12-24 00:00:00'
    ): void {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::never())->method('updateCampaign');
        $campaigns->expects(self::never())->method('insertCampaign');
        $drafts = $this->createMock(DraftSaving::class);
        $drafts->expects(self::never())->method('save');
        $lifecycle = $this->lifecycle($campaigns, $this->campaign($startsAt, self::ENDS), $drafts);

        try {
            $action === 'endNow'
                ? $lifecycle->endNow($versionId, 'anna')
                : $lifecycle->restoreAsDraft($versionId, 3, 'anna');
            self::fail('It was done.');
        } catch (VersionRefusedException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
    }

    public function testEndingARunningCampaignHandsBackNowAndKeepsEverythingElse(): void
    {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('updateCampaign')
            ->with(
                self::CAMPAIGN,
                'Black Friday',
                self::CHANGES,
                self::STARTS,
                self::NOW,
                self::NOW,
                'anna',
                4,
                self::NOTE
            );

        $this->lifecycle($campaigns)->endNow(self::CAMPAIGN, 'anna');
    }

    public function testUnschedulingACampaignKeepsItsChangesAndClearsItsDates(): void
    {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('updateCampaign')
            ->with(self::CAMPAIGN, 'Black Friday', self::CHANGES, null, null, self::NOW, 'anna', 4, self::NOTE);

        $this->lifecycle($campaigns)->unschedule(self::CAMPAIGN, 'anna');
    }

    public function testRunningACampaignAgainCopiesItsNameItsChangesAndItsNoteWithoutDates(): void
    {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::never())->method('updateCampaign');
        $campaigns->expects(self::once())->method('insertCampaign')
            ->with(self::MENU, 'Black Friday', self::CHANGES, null, null, self::NOW, 'anna', self::NOTE)
            ->willReturn(self::CAMPAIGN);

        $this->lifecycle($campaigns)->copyUndated(self::CAMPAIGN, 'anna');
    }

    public function testRestoringARegularVersionSavesItAsTheDraftAgainstTheRevisionReadAndNamesItsNumber(): void
    {
        $parser = F::parser();
        $drafts = $this->createMock(DraftSaving::class);
        $drafts->expects(self::once())->method('save')
            ->with(
                self::MENU,
                self::callback(static fn (DraftContentInterface $content): bool => [
                    $parser->print($content->getTree()),
                    $content->getDesign()->getAccent(),
                    $content->getPlacement(),
                ] === [F::menu([F::item('i_old')]), '#7a4b1f', null]),
                'anna',
                3,
                self::REGULAR_NUMBER
            )
            ->willReturn($this->draft());

        $draft = $this->lifecycle($this->createStub(CampaignStoreInterface::class), null, $drafts)
            ->restoreAsDraft(self::REGULAR, 3, 'anna');

        self::assertSame(self::DRAFT, $draft->getId());
    }

    private function lifecycle(
        CampaignStoreInterface $campaigns,
        ?VersionInterface $campaign = null,
        ?DraftSaving $drafts = null
    ): VersionLifecycle {
        $lookup = $this->createStub(VersionLookupInterface::class);
        $lookup->method('find')->willReturnMap([
            [self::CAMPAIGN, $campaign ?? $this->campaign(self::STARTS, self::ENDS)],
            [self::REGULAR, $this->regular()],
            [self::DRAFT, $this->draft()],
        ]);
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn(true);
        $clock = new UtcClockFake(self::NOW);

        return new VersionLifecycle(
            $lookup,
            new CampaignWrites(
                $campaigns,
                $lookup,
                new TransactionFake(),
                $locks,
                F::parser(),
                $clock,
                new CurrentRegular($this->createStub(RegularStoreInterface::class), new LiveVersionRule(), $clock),
                $this->createStub(LiveChanges::class)
            ),
            $drafts ?? $this->createStub(DraftSaving::class),
            new DraftContentFactoryFake(),
            $clock,
            new LiveVersionRule()
        );
    }

    private function campaign(string $startsAt, string $endsAt): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            self::CAMPAIGN,
            self::MENU,
            VersionInterface::KIND_CAMPAIGN,
            null,
            'Black Friday',
            null,
            self::CHANGES,
            null,
            $startsAt,
            $endsAt,
            '2026-11-20 10:00:00',
            'admin',
            self::NOTE,
            3
        );
    }

    private function regular(): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            self::REGULAR,
            self::MENU,
            VersionInterface::KIND_REGULAR,
            self::REGULAR_NUMBER,
            '',
            F::menu([F::item('i_old')]),
            null,
            '2026-01-01 00:00:00',
            null,
            null,
            '2026-01-01 00:00:00',
            'admin',
            '',
            1,
            '{"hl":"#7a4b1f"}'
        );
    }

    private function draft(): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            self::DRAFT,
            self::MENU,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            F::menu([F::item('i_new')]),
            null,
            null,
            null,
            null,
            '2026-12-01 00:00:00',
            'admin',
            '',
            3
        );
    }
}
