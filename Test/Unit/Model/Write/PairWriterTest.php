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
use Hryvinskyi\MegaMenu\Model\Schedule\LiveContentInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Schedule\Schedule;
use Hryvinskyi\MegaMenu\Model\Schedule\Switches;
use Hryvinskyi\MegaMenu\Model\Write\PairLock;
use Hryvinskyi\MegaMenu\Model\Write\PairWriter;
use Hryvinskyi\MegaMenu\Model\Write\PurgedTags;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LockManagerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture as S;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\SwitchFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VisitFixture as V;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenStoreFake;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesign;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\ScheduleInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Writing a menu for one store view: what is live now is built, compared with what is stored, and stored only when
 * it changed
 */
class PairWriterTest extends TestCase
{
    private const FIRST = '2026-12-01 10:00:00';
    private const LATER = '2026-12-01 11:00:00';
    private const NEXT_SWITCH = '2026-12-24 00:00:00';
    private const LOCK = 'hryvinskyi_mega_menu_write_7_1';

    /**
     * @var TreeInterface|null What is live, whichever instant the writer asks about
     */
    private ?TreeInterface $live = null;

    /**
     * @var array<string, TreeInterface> What is live at one instant, when the test makes it differ by instant
     */
    private array $liveAt = [];

    /**
     * @var string The instant the clock stands at
     */
    private string $now = self::FIRST;

    /**
     * @var WrittenStoreFake
     */
    private WrittenStoreFake $store;

    /**
     * @var MenuInterface The menu as the shop holds it, whenever the writer asks for it
     */
    private MenuInterface $menu;

    /**
     * @var MenuDesignInterface The Design of the regular version in effect, whichever instant the writer asks about
     */
    private MenuDesignInterface $design;

    protected function setUp(): void
    {
        $this->store = new WrittenStoreFake();
        $this->menu = F::menu();
        $this->design = F::design([]);
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>
     */
    private static function item(string $id, string $title, array $fields = []): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => ['k' => 'none']] + $fields;
    }

    /**
     * @param list<array<array-key, mixed>> $kids
     */
    private static function tree(array $kids): TreeInterface
    {
        return TreeFixture::parser()->parse(TreeFixture::menu($kids));
    }

    /**
     * The writer over what the test makes live, or over the schedule given
     *
     * @param LockManagerFake|null $locks
     * @param MenuRepositoryInterface|null $menus
     * @param Schedule|null $schedule
     * @return PairWriter
     */
    private function writer(
        ?LockManagerFake $locks = null,
        ?MenuRepositoryInterface $menus = null,
        ?Schedule $schedule = null
    ): PairWriter {
        $live = $this->createStub(LiveContentInterface::class);
        $live->method('contentAt')->willReturnCallback(
            function (int $menuId, string $instant): ?array {
                $tree = $this->liveAt[$instant] ?? $this->live;

                return $tree === null ? null : [
                    'regularId' => 1,
                    'version' => S::regular(1, 1, self::FIRST),
                    'tree' => $tree,
                    'design' => $this->design,
                ];
            }
        );
        $nextSwitch = $this->createStub(ScheduleInterface::class);
        $nextSwitch->method('nextSwitchAfter')->willReturn(self::NEXT_SWITCH);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturnCallback(
            fn (): \DateTimeImmutable => new \DateTimeImmutable($this->now, new \DateTimeZone('UTC'))
        );
        if ($menus === null) {
            $stub = $this->createStub(MenuRepositoryInterface::class);
            $stub->method('get')->willReturnCallback(fn (): MenuInterface => $this->menu);
            $menus = $stub;
        }

        return new PairWriter(
            $schedule ?? $nextSwitch,
            $schedule ?? $live,
            $menus,
            (new F())->builder(),
            $this->store,
            $this->store,
            new PurgedTags(new MenuCacheTags()),
            F::codec(),
            V::ruleDates(),
            new PairLock($locks ?? new LockManagerFake()),
            $clock
        );
    }

    /**
     * @return array<string, array{bool, list<string>, list<string>}>
     */
    public static function nothingLive(): array
    {
        return [
            'a written menu was stored: it is removed, with its bar, submenus, stylesheet and the store view' => [
                true,
                ['mgm_7', 'mgm_s_7', 'mgm_st_7', 'mgm_h_1'],
                [],
            ],
            'none was stored: nothing is cleaned' => [false, [], []],
        ];
    }

    /**
     * @param list<string> $cleaned
     * @param list<string> $left
     */
    #[DataProvider('nothingLive')]
    public function testAMenuWithNothingLiveHasNoWrittenMenu(bool $stored, array $cleaned, array $left): void
    {
        $writer = $this->writer();
        if ($stored) {
            $this->live = self::tree([self::item('i_a', 'Bags')]);
            $writer->write(F::MENU, F::STORE);
        }
        $this->live = null;
        $this->now = self::LATER;

        $tags = $writer->write(F::MENU, F::STORE);

        self::assertSame([$cleaned, $left], [$tags, array_keys($this->store->rows)]);
    }

    public function testAMenuWrittenAgainAsItWasOnlyMovesItsDatesAndCleansNothing(): void
    {
        $this->live = self::tree([self::item('i_a', 'Bags')]);
        $writer = $this->writer();
        $writer->write(F::MENU, F::STORE);
        $this->store->calls = [];
        $this->now = self::LATER;

        $tags = $writer->write(F::MENU, F::STORE);

        self::assertSame(
            [[], ['head 7:1', 'touch 7:1'], self::LATER, self::NEXT_SWITCH],
            [
                $tags,
                $this->store->calls,
                $this->store->rows['7:1']['writtenAt'],
                $this->store->rows['7:1']['nextChangeAt'],
            ]
        );
    }

    public function testAMenuThatChangedIsStoredWithItsRuleDatesAndNextSwitchAndCleansWhatChanged(): void
    {
        $this->live = self::tree([self::item('i_a', 'Bags')]);
        $writer = $this->writer();
        $writer->write(F::MENU, F::STORE);
        $this->live = self::tree([
            self::item('i_a', 'Handbags', ['cond' => V::rule(V::condition('date', '>=', '2026-12-20'))]),
        ]);
        $this->now = self::LATER;

        $tags = $writer->write(F::MENU, F::STORE);

        $row = $this->store->rows['7:1'];
        self::assertSame(
            [['mgm_7', 'mgm_s_7'], ['Handbags'], ['2026-12-20'], self::NEXT_SWITCH, self::LATER],
            [
                $tags,
                F::titles(F::codec()->decode($row['document'])->getEntries()),
                $row['ruleDates'],
                $row['nextChangeAt'],
                $row['writtenAt'],
            ]
        );
    }

    public function testTheInstantAndWhatIsLiveAreReadOnlyOnceTheLockOfThePairIsGiven(): void
    {
        $this->liveAt = [
            self::FIRST => self::tree([self::item('i_a', 'Bags')]),
            self::LATER => self::tree([self::item('i_a', 'Handbags')]),
        ];
        // Another writer of this pair held the lock and finished while this one waited for it.
        $locks = new LockManagerFake(true, function (): void {
            $this->now = self::LATER;
        });

        $tags = $this->writer($locks)->write(F::MENU, F::STORE);

        self::assertSame(
            [
                ['mgm_7', 'mgm_s_7', 'mgm_st_7', 'mgm_h_1'],
                ['Handbags'],
                ['lock ' . self::LOCK . ' 2', 'unlock ' . self::LOCK],
            ],
            [
                $tags,
                F::titles(F::codec()->decode($this->store->rows['7:1']['document'])->getEntries()),
                $locks->calls,
            ]
        );
    }

    public function testTheMenuIsStoredWithTheNameAndTheDesignItHasOnceTheLockOfThePairIsGiven(): void
    {
        $this->live = self::tree([self::item('i_a', 'Bags')]);
        $this->menu = F::menu('Winter');
        // The menu was renamed and a version of another Design went live while this writer waited for the turn of
        // the pair.
        $locks = new LockManagerFake(true, function (): void {
            $this->menu = F::menu('Spring');
            $this->design = F::design([MenuDesign::ALIGN => 'left']);
        });

        $this->writer($locks)->write(F::MENU, F::STORE);

        $written = F::codec()->decode($this->store->rows['7:1']['document']);
        self::assertSame(
            ['Spring', 'left'],
            [$written->getName(), $written->getDesign()->getAlign()]
        );
    }

    public function testWhileACampaignRunsTheMenuIsWrittenWithItsTreeAndTheDesignOfTheRegularVersion(): void
    {
        $versions = new VersionStoreFake([
            S::regular(
                1,
                1,
                '2026-11-01 00:00:00',
                F::MENU,
                '{"hl":"#2f5d50"}',
                TreeFixture::menu([self::item('i_a', 'Bags')])
            ),
            S::campaign(
                2,
                '2026-11-30 00:00:00',
                '2026-12-31 00:00:00',
                F::MENU,
                '[{"op":"set","id":"i_a","t":{"*":"Sale"}}]'
            ),
        ]);
        $schedule = new Schedule(
            $versions,
            $this->createStub(MenuRepositoryInterface::class),
            new LiveVersionRule(),
            new Switches(new LiveVersionRule(), new SwitchFactoryFake()),
            TreeFixture::changes()
        );

        $this->writer(null, null, $schedule)->write(F::MENU, F::STORE);

        $written = F::codec()->decode($this->store->rows['7:1']['document']);
        self::assertSame(
            [['Sale'], '#2f5d50'],
            [F::titles($written->getEntries()), $written->getDesign()->getAccent()]
        );
    }

    public function testAMenuDeletedWhileTheWriterWaitedForItsTurnIsNotWritten(): void
    {
        $this->live = self::tree([self::item('i_a', 'Bags')]);
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willThrowException(new NoSuchEntityException(__('No such entity.')));

        try {
            $this->writer(null, $menus)->write(F::MENU, F::STORE);
            self::fail('a menu that is gone is refused');
        } catch (NoSuchEntityException) {
            self::assertSame([], $this->store->rows, 'nothing was written for a menu that is gone');
        }
    }
}
