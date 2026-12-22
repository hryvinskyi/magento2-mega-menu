<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\HeaderSlotsInterface;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\Management\PlaceMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\RenameMenu;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\RecordingEventManager;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuSeedInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuSeedsInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\NewMenuFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Menus created, renamed, duplicated and placed through the contract the admin and the console call, over the real
 * tables
 */
#[DbIsolation(true)]
class MenuManagementTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const LONG_AGO = '2000-01-01 00:00:00';

    public function testAMenuCreatedForTheHeaderIsStoredAsADraftAndTheHeaderStillShowsTheThemesMenu(): void
    {
        $menu = $this->management()->create(
            $this->newMenu('Main menu', MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW], 'empty'),
            'admin'
        );

        $stored = Menus::repository()->get($menu->getId());
        self::assertSame(
            ['main-menu', [self::DEFAULT_STORE_VIEW], [VersionInterface::KIND_DRAFT], true, null],
            [
                $stored->getCode(),
                $stored->getStoreIds(),
                $this->kindsOf($menu->getId()),
                Menus::versions()->draftOf($menu->getId())->getTree()?->isEmpty(),
                $this->header()->menuIdOf(self::DEFAULT_STORE_VIEW),
            ]
        );
    }

    public function testASecondMenuWhoseNameGivesATakenIdentifierIsRefusedByTheStoredOne(): void
    {
        $this->management()->create($this->newMenu('Main menu'), 'admin');

        try {
            $this->management()->create($this->newMenu('Main  Menu!'), 'admin');
            self::fail('The second menu was created.');
        } catch (MenuRefusedException $refusal) {
            self::assertSame(
                [MenuRefusal::IdentifierTaken, 'main-menu'],
                [$refusal->getReason(), $refusal->getIdentifier()]
            );
        }
    }

    public function testAHeaderMenuForTheAdminsStoreViewIsRefusedAsAnUnknownStoreView(): void
    {
        try {
            $this->management()->create($this->newMenu('Main menu', MenuInterface::PLACE_HEADER, [0]), 'admin');
            self::fail('A menu for the admin was created.');
        } catch (MenuRefusedException $refusal) {
            self::assertSame(MenuRefusal::UnknownStoreView, $refusal->getReason());
        }
    }

    public function testADuplicateIsADraftOfTheLiveTreeAndDesignWithNoStoreViewCampaignOrSchedule(): void
    {
        $design = Menus::design(['align' => 'left', 'trigger' => 'click', 'hl' => '#2f5d50']);
        $source = Menus::stored(
            'main-menu',
            'Main menu',
            [self::DEFAULT_STORE_VIEW],
            Menus::tree(['i_draft']),
            Menus::design(['hl' => '#7a4b1f'])
        );
        $this->publish($source->getId(), ['i_live'], $design);
        Menus::versionStore()->insertCampaign(
            $source->getId(),
            'Black Friday',
            '[]',
            self::LONG_AGO,
            '2999-01-01 00:00:00',
            self::LONG_AGO,
            'admin'
        );

        $copy = $this->management()->duplicate($source->getId(), 'editor');
        $second = $this->management()->duplicate($source->getId(), 'editor');

        self::assertSame(
            [
                'Main menu (copy)',
                'main-menu-copy',
                MenuInterface::PLACE_HEADER,
                [],
                $design->toArray(),
                'editor',
                [VersionInterface::KIND_DRAFT],
                ['i_live'],
                'main-menu-copy-2',
            ],
            [
                $copy->getName(),
                $copy->getCode(),
                $copy->getPlace(),
                $copy->getStoreIds(),
                Menus::versions()->draftOf($copy->getId())->getDesign()?->toArray(),
                $copy->getUpdatedBy(),
                $this->kindsOf($copy->getId()),
                Menus::versions()->draftOf($copy->getId())->getTree()?->getIds(),
                $second->getCode(),
            ]
        );
    }

    public function testARenamedMenuKeepsItsIdentifierAndAMenuNeverPublishedAnnouncesNothing(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));

        $renamed = $this->management($events)->rename($menu->getId(), ' Top menu ', 'editor');

        $stored = Menus::repository()->get($menu->getId());
        self::assertSame(
            ['Top menu', 'main-menu', 'editor', []],
            [$stored->getName(), $stored->getCode(), $stored->getUpdatedBy(), $events->dataOf(LiveChanges::EVENT)]
        );
        self::assertSame($stored->getName(), $renamed->getName());
    }

    #[DataFixtureBeforeTransaction(StoreFixture::class, as: 'second')]
    public function testALiveMenuTakesTheHeaderOfAStoreViewItIsPlacedInAtOnceAndGivesEveryHeaderBackPlacedByHand(): void
    {
        $second = $this->secondStoreId();
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW]);
        $this->publish($menu->getId(), ['i_live']);
        Objects::get(HeaderSlotsInterface::class)->assign($menu->getId(), [self::DEFAULT_STORE_VIEW]);
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));
        $management = $this->management($events);

        $management->place($menu->getId(), MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW, $second], 'admin');
        $inTheHeader = [
            $this->header()->menuIdOf(self::DEFAULT_STORE_VIEW),
            $this->header()->menuIdOf($second),
        ];
        $placed = $management->place(
            $menu->getId(),
            MenuInterface::PLACE_MANUAL,
            [self::DEFAULT_STORE_VIEW, $second],
            'admin'
        );

        self::assertSame(
            [
                [$menu->getId(), $menu->getId()],
                [null, null],
                [
                    ['menu_id' => $menu->getId(), 'reason' => 'placed', 'store_ids' => [$second]],
                    [
                        'menu_id' => $menu->getId(),
                        'reason' => 'placed',
                        'store_ids' => [self::DEFAULT_STORE_VIEW, $second],
                    ],
                ],
                MenuInterface::PLACE_MANUAL,
            ],
            [
                $inTheHeader,
                [$this->header()->menuIdOf(self::DEFAULT_STORE_VIEW), $this->header()->menuIdOf($second)],
                $events->dataOf(LiveChanges::EVENT),
                $placed->getPlace(),
            ]
        );
    }

    public function testAMenuNeverPublishedTakesNoHeaderWhenPlacedInIt(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');
        $events = new RecordingEventManager(Objects::get(ManagerInterface::class));

        $placed = $this->management($events)->place(
            $menu->getId(),
            MenuInterface::PLACE_HEADER,
            [self::DEFAULT_STORE_VIEW],
            'admin'
        );

        self::assertSame(
            [[self::DEFAULT_STORE_VIEW], null, []],
            [
                $placed->getStoreIds(),
                $this->header()->menuIdOf(self::DEFAULT_STORE_VIEW),
                $events->dataOf(LiveChanges::EVENT),
            ]
        );
    }

    public function testADraftPlacementSavedForAMenuNeverPublishedPlacesTheMenuAtOnceAndTakesNoHeader(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');

        Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content(
                Menus::tree(),
                null,
                Menus::placement(MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW])
            ),
            'admin'
        );

        $stored = Menus::repository()->get($menu->getId());
        self::assertSame(
            [MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW], null],
            [$stored->getPlace(), $stored->getStoreIds(), $this->header()->menuIdOf(self::DEFAULT_STORE_VIEW)]
        );
    }

    public function testALiveMenuPlacedThroughTheContractKeepsThatPlacementWhenItsDraftIsPublished(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW]);
        $this->publish($menu->getId(), ['i_live']);
        Objects::get(HeaderSlotsInterface::class)->assign($menu->getId(), [self::DEFAULT_STORE_VIEW]);
        Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content(
                Menus::tree(['i_new']),
                null,
                Menus::placement(MenuInterface::PLACE_HEADER, [self::DEFAULT_STORE_VIEW])
            ),
            'admin'
        );
        $read = Menus::versions()->draftOf($menu->getId())->getRevision();

        $this->management()->place($menu->getId(), MenuInterface::PLACE_MANUAL, [self::DEFAULT_STORE_VIEW], 'console');
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');

        $stored = Menus::repository()->get($menu->getId());
        self::assertSame(
            [MenuInterface::PLACE_MANUAL, [self::DEFAULT_STORE_VIEW], null, ['i_new'], $read + 1],
            [
                $stored->getPlace(),
                $stored->getStoreIds(),
                $this->header()->menuIdOf(self::DEFAULT_STORE_VIEW),
                Menus::versions()->draftOf($menu->getId())->getTree()?->getIds(),
                Menus::versions()->draftOf($menu->getId())->getRevision(),
            ]
        );
    }

    public function testANewMenuIsOfferedToStartFromTheCatalogueACopyOfAMenuOrNothingInThatOrder(): void
    {
        self::assertSame(
            ['catalogue', 'copy', 'empty'],
            array_map(
                static fn (MenuSeedInterface $seed): string => $seed->getCode(),
                Objects::get(MenuSeedsInterface::class)->all()
            )
        );
    }

    /**
     * The contract as the container builds it; with a recording event manager, the use case of placing tells it
     */
    private function management(?RecordingEventManager $events = null): MenuManagementInterface
    {
        if ($events === null) {
            return Objects::get(MenuManagementInterface::class);
        }
        $changes = Objects::create(LiveChanges::class, ['eventManager' => $events]);

        return Objects::create(
            MenuManagementInterface::class,
            [
                'placing' => Objects::create(PlaceMenu::class, ['changes' => $changes]),
                'renaming' => Objects::create(RenameMenu::class, ['changes' => $changes]),
            ]
        );
    }

    /**
     * @param list<int> $storeIds
     */
    private function newMenu(
        string $name,
        string $place = MenuInterface::PLACE_MANUAL,
        array $storeIds = [],
        string $seed = 'empty'
    ): NewMenuInterface {
        return Objects::get(NewMenuFactoryInterface::class)->create($name, $place, $storeIds, $seed);
    }

    /**
     * Store a regular version that went live long ago, as publishing would
     *
     * @param list<string> $itemIds
     * @param MenuDesignInterface|null $design null for the default Design
     */
    private function publish(int $menuId, array $itemIds, ?MenuDesignInterface $design = null): void
    {
        Menus::versionStore()->insertRegular(
            $menuId,
            1,
            Menus::parser()->print(Menus::tree($itemIds)),
            $design ?? Menus::design(),
            self::LONG_AGO,
            self::LONG_AGO,
            'admin',
            ''
        );
    }

    /**
     * @return list<string>
     */
    private function kindsOf(int $menuId): array
    {
        return array_map(
            static fn (VersionInterface $version): string => $version->getKind(),
            Menus::versions()->listOf($menuId)
        );
    }

    private function header(): HeaderPlacementInterface
    {
        return Objects::get(HeaderPlacementInterface::class);
    }

    private function secondStoreId(): int
    {
        $second = DataFixtureStorageManager::getStorage()->get('second');
        self::assertInstanceOf(StoreInterface::class, $second);

        return (int)$second->getId();
    }
}
