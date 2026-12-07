<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Write\MenuWriter;
use Hryvinskyi\MegaMenu\Model\Write\MenuWritingInterface;
use Hryvinskyi\MegaMenu\Model\Write\PairLock;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Hryvinskyi\MegaMenu\Model\Write\PurgedTags;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CachePurgerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuLogFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitFixture as V;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\TestCase;

/**
 * Writing a menu for a reason: the store views written, one purge of what changed and one line of the log
 */
class MenuWriterTest extends TestCase
{
    private const SECOND_STORE = 2;

    /**
     * @var WrittenStoreFake
     */
    private WrittenStoreFake $store;

    /**
     * @var CachePurgerFake
     */
    private CachePurgerFake $purger;

    /**
     * @var MenuLogFake
     */
    private MenuLogFake $log;

    protected function setUp(): void
    {
        $this->store = new WrittenStoreFake();
        $this->purger = new CachePurgerFake();
        $this->log = new MenuLogFake();
    }

    /**
     * @param list<array<array-key, mixed>> $kids
     */
    private static function tree(array $kids): string
    {
        return TreeFixture::menu($kids);
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(string $id, string $title): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => ['k' => 'none']];
    }

    private function writer(?MenuRepositoryInterface $menus = null): MenuWriter
    {
        $schedule = $this->createStub(ScheduleInterface::class);
        $schedule->method('liveTreeAt')
            ->willReturn(TreeFixture::parser()->parse(self::tree([self::item('i_live', 'Live item')])));
        $schedule->method('nextSwitchAfter')->willReturn(null);
        if ($menus === null) {
            $menus = $this->createStub(MenuRepositoryInterface::class);
            $menus->method('get')->willReturn(F::menu());
        }
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('UTC')));
        $builder = (new F())->builder();

        return new MenuWriter(
            $menus,
            new PairWriter(
                $schedule,
                $menus,
                $builder,
                $this->store,
                $this->store,
                new PurgedTags(new MenuCacheTags()),
                F::codec(),
                V::ruleDates(),
                new PairLock(new LockManagerFake()),
                $clock
            ),
            $this->store,
            $this->purger,
            $this->log
        );
    }

    public function testAPublishIsOneLineOfTheLogWhateverTheNumberOfStoreViewsItWrote(): void
    {
        $writer = $this->writer();

        $writer->writeFor(7, [F::STORE, self::SECOND_STORE], MenuWritingInterface::PUBLISHED);
        $writer->writeFor(7, [F::STORE, self::SECOND_STORE], MenuWritingInterface::PUBLISHED);

        self::assertSame(
            [[
                'menu' => 'main-menu',
                'store_ids' => [F::STORE, self::SECOND_STORE],
                'reason' => 'published',
                'tags' => ['mgm_7', 'mgm_s_7', 'mgm_h_1', 'mgm_h_2'],
            ]],
            array_column($this->log->lines, 'context')
        );
    }

    public function testTheTagsOfEveryStoreViewWrittenAreCleanedOnceLeavingOutThoseCleanedAlready(): void
    {
        $changed = $this->writer()->writeFor(
            7,
            [self::SECOND_STORE, F::STORE],
            MenuWritingInterface::PUBLISHED,
            ['mgm_h_2']
        );

        self::assertSame(
            [[F::STORE, self::SECOND_STORE], [['mgm_7', 'mgm_s_7', 'mgm_h_1']]],
            [$changed, $this->purger->purges]
        );
    }

    public function testAStoreViewWhoseWriteFailsIsHandedOverAndTheOthersAreWrittenPurgedAndLoggedOnce(): void
    {
        $this->store->failingStoreIds = [F::STORE];
        $failed = [];

        $changed = $this->writer()->writeFor(
            7,
            [F::STORE, self::SECOND_STORE],
            MenuWritingInterface::PUBLISHED,
            [],
            static function (int $storeId, \Throwable $failure) use (&$failed): void {
                $failed[] = [$storeId, $failure->getMessage()];
            }
        );

        self::assertSame(
            [
                [self::SECOND_STORE],
                [[F::STORE, 'The written menu of 7:1 could not be saved.']],
                [['mgm_7', 'mgm_s_7', 'mgm_h_2']],
                [[self::SECOND_STORE]],
            ],
            [
                $changed,
                $failed,
                $this->purger->purges,
                array_column(array_column($this->log->lines, 'context'), 'store_ids'),
            ]
        );
    }

    public function testWithNobodyToHandItToAFailedWriteIsThrown(): void
    {
        $this->store->failingStoreIds = [F::STORE];

        $this->expectExceptionMessage('The written menu of 7:1 could not be saved.');

        $this->writer()->writeFor(7, [F::STORE], MenuWritingInterface::PUBLISHED);
    }

    public function testWritingEveryMenuHandsOverAMenuThatCannotBeReadAndStillWritesTheMenusAfterIt(): void
    {
        $this->store->headers = [1 => 7, 2 => 8, 3 => 9];
        $failed = [];

        $this->writer($this->menusWithoutMenu8())->writeEvery(
            MenuWritingInterface::NIGHTLY,
            static function (int $menuId, ?int $storeId, \Throwable $failure) use (&$failed): void {
                $failed[] = [$menuId, $storeId, $failure->getMessage()];
            }
        );

        self::assertSame(
            [['7:1', '9:3'], [[8, null, 'No menu has the id 8.']]],
            [array_keys($this->store->rows), $failed]
        );
    }

    public function testWritingEveryMenuWithNobodyToHandAFailureToThrowsIt(): void
    {
        $this->store->headers = [1 => 7, 2 => 8, 3 => 9];

        $this->expectExceptionMessage('No menu has the id 8.');

        $this->writer($this->menusWithoutMenu8())->writeEvery(MenuWritingInterface::NIGHTLY);
    }

    /**
     * Menus 7 and 9, each serving the store view the test places it in; menu 8 was deleted
     */
    private function menusWithoutMenu8(): MenuRepositoryInterface
    {
        $factory = new MenuFactoryFake();
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturnCallback(
            static function (int $menuId) use ($factory): MenuInterface {
                if ($menuId === 8) {
                    throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
                }

                return $factory->menu(
                    $menuId,
                    'menu-' . $menuId,
                    'Menu ' . $menuId,
                    MenuInterface::PLACE_HEADER,
                    [],
                    (new MenuDesignReader($factory))->defaults(),
                    '2026-12-01 10:00:00',
                    'console'
                );
            }
        );

        return $menus;
    }
}
