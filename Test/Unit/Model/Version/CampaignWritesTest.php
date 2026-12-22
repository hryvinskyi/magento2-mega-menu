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
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A campaign is replaced only by a save made against the revision it holds now, and only as a campaign of its own
 * menu; each save leaves it one revision on
 *
 * Two people editing one campaign each read a revision with it; the one whose revision the campaign no longer holds
 * is refused and nothing of theirs is stored. A save that names no revision replaces the campaign whatever it holds.
 */
class CampaignWritesTest extends TestCase
{
    private const MENU = 7;
    private const CAMPAIGN = 31;
    private const CHANGES = '[{"op":"move","id":"i_a","to":0}]';
    private const SAVED_AT = '2026-12-04 10:00:00';
    private const NOTE = 'Sale becomes Black Friday and moves to the front';

    /**
     * @return array<string, array{int|null}>
     */
    public static function acceptedReplacements(): array
    {
        return [
            'the revision the campaign holds' => [3],
            'no revision at all' => [null],
        ];
    }

    #[DataProvider('acceptedReplacements')]
    public function testAnAcceptedReplacementStoresTheCampaignOneRevisionOn(?int $revision): void
    {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('updateCampaign')
            ->with(self::CAMPAIGN, 'Black Friday', self::CHANGES, null, null, self::SAVED_AT, 'anna', 4, self::NOTE);

        $this->writes($campaigns, $this->campaign(self::MENU, 3))->save(
            self::MENU,
            self::CAMPAIGN,
            'Black Friday',
            F::parser()->parseChanges(self::CHANGES),
            null,
            null,
            'anna',
            $revision
        );
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function notes(): array
    {
        return [
            'a save that says nothing of the note keeps it' => [null, self::NOTE],
            'a new note takes its place' => ['Free delivery banner', 'Free delivery banner'],
            'an emptied note is taken away' => ['', ''],
        ];
    }

    #[DataProvider('notes')]
    public function testASaveOfACampaignKeepsItsNoteUnlessItBringsOneOfItsOwn(?string $given, string $stored): void
    {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::once())->method('updateCampaign')
            ->with(self::CAMPAIGN, 'Black Friday', self::CHANGES, null, null, self::SAVED_AT, 'anna', 4, $stored);

        $this->writes($campaigns, $this->campaign(self::MENU, 3))->save(
            self::MENU,
            self::CAMPAIGN,
            'Black Friday',
            F::parser()->parseChanges(self::CHANGES),
            null,
            null,
            'anna',
            3,
            $given
        );
    }

    /**
     * @return array<string, array{class-string<\Throwable>, bool, int, int}>
     */
    public static function refusedReplacements(): array
    {
        return [
            'a revision the campaign no longer holds' => [StaleDraftException::class, true, self::MENU, 2],
            'a campaign of another menu' => [NoSuchEntityException::class, true, 8, 3],
            'a menu that is gone' => [NoSuchEntityException::class, false, self::MENU, 3],
        ];
    }

    /**
     * @param class-string<\Throwable> $refusal
     */
    #[DataProvider('refusedReplacements')]
    public function testARefusedReplacementStoresNothing(
        string $refusal,
        bool $menuFound,
        int $campaignMenu,
        int $revision
    ): void {
        $campaigns = $this->createMock(CampaignStoreInterface::class);
        $campaigns->expects(self::never())->method('updateCampaign');
        $campaigns->expects(self::never())->method('insertCampaign');

        $this->expectException($refusal);

        $this->writes($campaigns, $this->campaign($campaignMenu, 3), $menuFound)->save(
            self::MENU,
            self::CAMPAIGN,
            'Black Friday',
            F::parser()->parseChanges(self::CHANGES),
            null,
            null,
            'anna',
            $revision
        );
    }

    private function writes(
        CampaignStoreInterface $campaigns,
        VersionInterface $campaign,
        bool $menuFound = true
    ): CampaignWrites {
        $lookup = $this->createStub(VersionLookupInterface::class);
        $lookup->method('find')->willReturnMap([[self::CAMPAIGN, $campaign]]);
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn($menuFound);
        $clock = new UtcClockFake(self::SAVED_AT);

        return new CampaignWrites(
            $campaigns,
            $lookup,
            new TransactionFake(),
            $locks,
            F::parser(),
            $clock,
            new CurrentRegular($this->createStub(RegularStoreInterface::class), new LiveVersionRule(), $clock),
            $this->createStub(LiveChanges::class)
        );
    }

    private function campaign(int $menuId, int $revision): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            self::CAMPAIGN,
            $menuId,
            VersionInterface::KIND_CAMPAIGN,
            null,
            'Black Friday',
            null,
            self::CHANGES,
            null,
            null,
            null,
            '2026-11-20 10:00:00',
            'admin',
            self::NOTE,
            $revision
        );
    }
}
