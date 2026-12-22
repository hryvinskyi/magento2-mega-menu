<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishingScheduleInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Publishing a menu's draft through the contract the console and the admin call, over the real tables
 */
#[DbIsolation(true)]
class PublishingTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const LONG_AGO = '2000-01-01 00:00:00';

    #[DataFixtureBeforeTransaction(StoreFixture::class, as: 'second')]
    public function testADraftThatDiffersBecomesTheNextVersionAndTakesTheHeaderOfEveryStoreViewTheMenuServes(): void
    {
        $second = $this->secondStoreId();
        $menu = Menus::stored(
            'main-menu',
            'Main menu',
            [self::DEFAULT_STORE_VIEW, $second],
            Menus::tree(['i_home', 'i_sale'])
        );
        $this->storeRegular($menu->getId(), 14, ['i_home'], self::LONG_AGO);
        $other = Menus::stored('other-menu', 'Other menu', [$second]);
        $this->storeRegular($other->getId(), 1, ['i_other'], self::LONG_AGO);
        Objects::get(HeaderSlotsInterface::class)->assign($menu->getId(), [self::DEFAULT_STORE_VIEW]);
        Objects::get(HeaderSlotsInterface::class)->assign($other->getId(), [$second]);
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));

        $published = $this->publishing($events)->publish($menu->getId(), 'admin', 'Sale in the bar');

        $header = Objects::get(HeaderPlacementInterface::class);
        self::assertSame(
            [
                15,
                [[14, ['i_home']], [15, ['i_home', 'i_sale']]],
                0,
                [$menu->getId(), $menu->getId()],
                [['menu_id' => $menu->getId(), 'reason' => 'published', 'store_ids' => [$second]]],
            ],
            [
                $published->getNumber(),
                array_map(
                    static fn (VersionInterface $version): array => [
                        $version->getNumber(),
                        $version->getTree()?->getIds(),
                    ],
                    Menus::versionStore()->regularsOf($menu->getId())
                ),
                Menus::versions()->unpublishedChanges($menu->getId()),
                [$header->menuIdOf(self::DEFAULT_STORE_VIEW), $header->menuIdOf($second)],
                $events->dataOf(LiveChanges::EVENT),
            ]
        );
    }

    #[DataFixtureBeforeTransaction(StoreFixture::class, as: 'second')]
    public function testADraftPlacedInOneMoreStoreViewTakesItsHeaderOnlyWhenItIsPublished(): void
    {
        $second = $this->secondStoreId();
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        $this->storeRegular($menu->getId(), 1, ['i_home'], self::LONG_AGO);
        Objects::get(HeaderSlotsInterface::class)->assign($menu->getId(), [self::DEFAULT_STORE_VIEW]);
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));
        $header = Objects::get(HeaderPlacementInterface::class);

        Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content(
                Menus::tree(['i_home']),
                null,
                Menus::placement(MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW, $second])
            ),
            'admin'
        );
        $saved = [
            $header->menuIdOf($second),
            Menus::repository()->get($menu->getId())->getStoreIds(),
            Menus::versions()->unpublishedChanges($menu->getId()),
        ];
        $this->publishing($events)->publish($menu->getId(), 'admin');

        self::assertSame(
            [
                [null, [self::DEFAULT_STORE_VIEW], 1],
                [$menu->getId(), [self::DEFAULT_STORE_VIEW, $second]],
                [['menu_id' => $menu->getId(), 'reason' => 'published', 'store_ids' => [$second]]],
            ],
            [
                $saved,
                [$header->menuIdOf($second), Menus::repository()->get($menu->getId())->getStoreIds()],
                $events->dataOf(LiveChanges::EVENT),
            ]
        );
    }

    public function testADraftThatDiffersOnlyInItsDesignIsOneChangeAndIsPublished(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        $this->publishing()->publish($menu->getId(), 'admin');
        Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content(
                Menus::tree(['i_home']),
                Menus::design(['hl' => '#7a4b1f']),
                Menus::placement(MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW])
            ),
            'admin'
        );

        $changes = Menus::versions()->unpublishedChanges($menu->getId());
        $published = $this->publishing()->publish($menu->getId(), 'admin');

        self::assertSame(
            [1, 2, '#7a4b1f'],
            [$changes, $published->getNumber(), $published->getDesign()?->getAccent()]
        );
    }

    public function testADraftThatDoesNotDifferFromWhatIsLiveIsRefusedAndNothingIsStored(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        $this->publishing()->publish($menu->getId(), 'admin');

        try {
            $this->publishing()->publish($menu->getId(), 'admin');
            self::fail('A draft equal to what is live was published.');
        } catch (NothingToPublishException) {
            self::assertSame([1], $this->numbersOf($menu->getId()));
        }
    }

    public function testPublishingNowTakesThePlaceOfAPublishWaitingForItsTime(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        $this->storeRegular($menu->getId(), 1, ['i_old'], self::LONG_AGO);
        $schedule = Objects::get(PublishingScheduleInterface::class);
        $schedule->publishAt(
            $menu->getId(),
            new \DateTimeImmutable('2030-06-01 10:00:00', new \DateTimeZone('UTC')),
            'admin',
            ''
        );

        $published = $this->publishing()->publish($menu->getId(), 'admin');

        self::assertSame(
            [null, [1, 2], $published->getId()],
            [
                $schedule->pendingOf($menu->getId()),
                $this->numbersOf($menu->getId()),
                Menus::versions()->regularInEffect($menu->getId())?->getId(),
            ]
        );
    }

    public function testAMenuNeverPublishedIsPublishedEvenWithAnEmptyDraft(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW]);

        $published = $this->publishing()->publish($menu->getId(), 'console');

        self::assertSame(
            [1, true, $menu->getId()],
            [
                $published->getNumber(),
                $published->getTree()?->isEmpty(),
                Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
            ]
        );
    }

    #[Config('hryvinskyi_mega_menu/versions/keep', 10)]
    public function testPublishingKeepsTheTenNewestPublishedVersionsTheLiveOneCountedAndEveryCampaign(): void
    {
        $menu = $this->menuPublishedTwelveTimes();
        $campaign = Menus::versionStore()->insertCampaign(
            $menu->getId(),
            'Black Friday',
            '[]',
            '2000-01-02 00:00:00',
            '2000-01-03 00:00:00',
            self::LONG_AGO,
            'admin'
        );

        $this->publishing()->publish($menu->getId(), 'admin');

        self::assertSame(
            [[4, 5, 6, 7, 8, 9, 10, 11, 12, 13], VersionInterface::KIND_CAMPAIGN],
            [$this->numbersOf($menu->getId()), Menus::versionStore()->find($campaign)?->getKind()]
        );
    }

    #[Config('hryvinskyi_mega_menu/versions/keep', 10)]
    public function testSavingALowerNumberToKeepRemovesTheOldestVersionsWithoutAPublish(): void
    {
        $menu = $this->menuPublishedTwelveTimes();

        Objects::get(ManagerInterface::class)->dispatch(
            'admin_system_config_changed_section_hryvinskyi_mega_menu',
            ['website' => '', 'store' => '', 'changed_paths' => ['hryvinskyi_mega_menu/versions/keep']]
        );

        self::assertSame([3, 4, 5, 6, 7, 8, 9, 10, 11, 12], $this->numbersOf($menu->getId()));
    }

    private function menuPublishedTwelveTimes(): MenuInterface
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_new']));
        for ($number = 1; $number <= 12; $number++) {
            $this->storeRegular($menu->getId(), $number, ['i_old'], sprintf('2000-01-%02d 00:00:00', $number));
        }

        return $menu;
    }

    /**
     * @param int $menuId
     * @param int $number
     * @param list<string> $itemIds
     * @param string $liveFrom
     */
    private function storeRegular(int $menuId, int $number, array $itemIds, string $liveFrom): void
    {
        Menus::versionStore()->insertRegular(
            $menuId,
            $number,
            Menus::parser()->print(Menus::tree($itemIds)),
            Menus::design(),
            $liveFrom,
            $liveFrom,
            'admin',
            ''
        );
    }

    /**
     * @param int $menuId
     * @return list<int|null>
     */
    private function numbersOf(int $menuId): array
    {
        return array_map(
            static fn (VersionInterface $version): ?int => $version->getNumber(),
            Menus::versionStore()->regularsOf($menuId)
        );
    }

    private function publishing(?ManagerInterface $events = null): PublishingInterface
    {
        $changes = Objects::create(
            LiveChanges::class,
            ['eventManager' => $events ?? Objects::get(ManagerInterface::class)]
        );

        return Objects::create(PublishingInterface::class, ['changes' => $changes]);
    }

    private function secondStoreId(): int
    {
        $second = DataFixtureStorageManager::getStorage()->get('second');
        self::assertInstanceOf(StoreInterface::class, $second);

        return (int)$second->getId();
    }
}
