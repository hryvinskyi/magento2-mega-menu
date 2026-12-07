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
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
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

    public function testADraftThatDoesNotDifferFromWhatIsLiveIsRefusedAndNothingIsStored(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        $this->storeRegular($menu->getId(), 1, ['i_home'], self::LONG_AGO);

        try {
            $this->publishing()->publish($menu->getId(), 'admin');
            self::fail('A draft equal to what is live was published.');
        } catch (NothingToPublishException) {
            self::assertSame([1], $this->numbersOf($menu->getId()));
        }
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
    public function testPublishingKeepsTheTenNewestReplacedVersionsTheLiveOneAndEveryCampaign(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_new']));
        for ($number = 1; $number <= 12; $number++) {
            $this->storeRegular($menu->getId(), $number, ['i_old'], sprintf('2000-01-%02d 00:00:00', $number));
        }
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
            [[3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13], VersionInterface::KIND_CAMPAIGN],
            [$this->numbersOf($menu->getId()), Menus::versionStore()->find($campaign)?->getKind()]
        );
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
