<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\NothingToPublishException;
use Hryvinskyi\MegaMenuApi\Api\PublishingOutlookInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\ClosedRequests;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftDifference;
use Hryvinskyi\MegaMenu\Model\Version\PublishRequests;
use Hryvinskyi\MegaMenu\Model\Version\UnpublishedChanges;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PublishRequestStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ScheduleFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\VersionStoreFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Someone who may not publish a menu leaves one request on its draft: who asked and when
 *
 * One request stands for a menu: the first to ask is the one it names, and only they take it back. It is left only
 * on a draft that differs from what is live, and it goes once that is no longer so: the draft was published, was
 * saved equal to what is live, or a published version was put in its place.
 */
class PublishRequestsTest extends TestCase
{
    private const MENU = 7;
    private const NOW = '2026-11-18 10:42:00';

    public function testTheFirstToAskIsTheOneTheRequestNamesAndASecondPressChangesNothing(): void
    {
        $store = new PublishRequestStoreFake();
        $requests = $this->requests($store, 'i_new');

        $answers = [$requests->ask(self::MENU, 'olena'), $requests->ask(self::MENU, 'petro')];
        $standing = $requests->of(self::MENU);

        self::assertSame(
            [[true, false], 'olena', self::NOW],
            [$answers, $standing?->getAskedBy(), $standing?->getAskedAt()]
        );
    }

    public function testADraftEqualToWhatIsLiveHasNothingToAskFor(): void
    {
        $store = new PublishRequestStoreFake();

        try {
            $this->requests($store, 'i_live')->ask(self::MENU, 'olena');
            self::fail('The request was left.');
        } catch (NothingToPublishException) {
            self::assertSame([], $store->requests);
        }
    }

    public function testOnlyWhoAskedTakesTheRequestBack(): void
    {
        $requests = $this->requests(new PublishRequestStoreFake(), 'i_new');
        $requests->ask(self::MENU, 'olena');

        $byAnother = $requests->takeBack(self::MENU, 'petro');
        $left = $requests->of(self::MENU)?->getAskedBy();
        $byTheAsker = $requests->takeBack(self::MENU, 'olena');

        self::assertSame(
            [false, 'olena', true, null],
            [$byAnother, $left, $byTheAsker, $requests->of(self::MENU)]
        );
    }

    /**
     * @return array<string, array{string, bool, bool}>
     */
    public static function replacedDrafts(): array
    {
        return [
            'a save that still differs from what is live keeps it' => ['i_newer', false, true],
            'a save equal to what is live leaves nothing to ask for' => ['i_live', false, false],
            'a published version put back takes the place of the draft asked about' => ['i_old', true, false],
        ];
    }

    #[DataProvider('replacedDrafts')]
    public function testARequestStandsWhileTheDraftItWasLeftOnDiffersFromWhatIsLive(
        string $item,
        bool $restored,
        bool $stands
    ): void {
        $store = new PublishRequestStoreFake();
        $store->insert(self::MENU, 'olena', self::NOW);

        (new ClosedRequests($store, $this->changes($item)))->draftReplaced(self::MENU, $restored);

        self::assertSame($stands, isset($store->requests[self::MENU]));
    }

    /**
     * The requests of a menu whose draft holds one item of the bar, and whose live version holds the item `i_live`
     */
    private function requests(PublishRequestStoreFake $store, string $draftItem): PublishRequests
    {
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn(true);

        return new PublishRequests(
            $store,
            new TransactionFake(),
            $locks,
            $this->changes($draftItem),
            new UtcClockFake(self::NOW)
        );
    }

    private function changes(string $draftItem): UnpublishedChanges
    {
        $menu = (new MenuFactoryFake())
            ->menu(self::MENU, 'main', 'Main', MenuInterface::PLACE_MANUAL, [], self::NOW, 'anna');
        $draft = (new MenuFactoryFake([$menu]))->version(
            12,
            self::MENU,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            F::menu([F::item($draftItem)]),
            null,
            null,
            null,
            null,
            self::NOW,
            'olena',
            ''
        );
        $versions = new VersionStoreFake([
            $draft,
            ScheduleFixture::regular(11, 1, '2026-11-03 09:12:00', tree: F::menu([F::item('i_live')])),
        ]);

        return new UnpublishedChanges(
            $versions,
            new CurrentRegular($versions, new LiveVersionRule(), new UtcClockFake(self::NOW)),
            new MenuStoreFake([$menu]),
            new DraftDifference(F::diff(), $this->createStub(PublishingOutlookInterface::class))
        );
    }
}
