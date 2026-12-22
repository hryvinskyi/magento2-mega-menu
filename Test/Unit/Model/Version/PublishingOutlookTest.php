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
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenu\Model\Menu\HeaderHandover;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\PublishingOutlook;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PlacementFactoryFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Publishing a menu whose draft places it in the header gives it the header of every store view the draft names;
 * publishing a draft placed by hand gives it no header at all
 *
 * This is the answer a screen shows before it publishes, so it names the headers that change hands and none the menu
 * holds already.
 */
class PublishingOutlookTest extends TestCase
{
    private const MENU = 7;
    private const HEADER = MenuInterface::PLACE_HEADER;
    private const MANUAL = MenuInterface::PLACE_MANUAL;

    /**
     * @return array<string, array{string, list<int>, list<int>, list<int>}>
     */
    public static function placings(): array
    {
        return [
            'a menu that holds no header takes every one its draft names' => [self::HEADER, [2, 1], [], [2, 1]],
            'a header the menu holds already does not change hands' => [self::HEADER, [1, 2], [1], [2]],
            'a draft placed by hand takes no header' => [self::MANUAL, [1, 2], [], []],
        ];
    }

    /**
     * @param list<int> $served
     * @param list<int> $held
     * @param list<int> $taken
     */
    #[DataProvider('placings')]
    public function testAPublishTakesTheHeadersItsDraftNamesAndTheMenuDoesNotHold(
        string $place,
        array $served,
        array $held,
        array $taken
    ): void {
        self::assertSame(
            $taken,
            $this->outlook($this->version($place, $served), $held)->headersTakenBy(self::MENU)
        );
    }

    /**
     * Where the draft places the menu, the headers the menu holds, and where a publish that waits for the minute job
     * places it
     *
     * @return array<string, array{string, list<int>, list<int>, array{string, list<int>}|null, bool}>
     */
    public static function drafts(): array
    {
        return [
            'the draft names the store views it is in, one of them twice' => [
                self::HEADER, [2, 1, 2], [1, 2], null, false,
            ],
            'the draft places it elsewhere' => [self::MANUAL, [1, 2], [1, 2], null, true],
            'the draft adds a store view' => [self::HEADER, [1, 2, 3], [1, 2], null, true],
            'the draft leaves a store view' => [self::HEADER, [1], [1, 2], null, true],
            'another menu took one of its headers' => [self::HEADER, [1, 2], [1], null, true],
            'the draft follows a publish that waits for the minute job' => [
                self::MANUAL, [3], [1, 2], [self::MANUAL, [3]], false,
            ],
            'the headers are about to follow a publish that waits' => [
                self::HEADER, [1, 3], [1, 2], [self::HEADER, [1, 3]], false,
            ],
            'the draft differs from a publish that waits' => [
                self::HEADER, [1, 2], [1, 2], [self::MANUAL, [3]], true,
            ],
        ];
    }

    /**
     * @param list<int> $served
     * @param list<int> $held
     * @param array{string, list<int>}|null $waiting
     */
    #[DataProvider('drafts')]
    public function testAPublishMovesAMenuToAnotherPlaceOrIntoAHeaderItDoesNotHold(
        string $place,
        array $served,
        array $held,
        ?array $waiting,
        bool $moves
    ): void {
        $draft = $this->version($place, $served);
        $live = $this->createStub(VersionInterface::class);
        $live->method('getUnappliedPlacement')->willReturn(
            $waiting === null ? null : (new PlacementFactoryFake())->create(...$waiting)
        );
        $menu = (new MenuFactoryFake())
            ->menu(self::MENU, 'main', 'Main', self::HEADER, [1, 2], '2026-12-01 10:00:00', 'admin');

        self::assertSame($moves, $this->outlook($draft, $held)->movesMenu($live, $draft, $menu));
    }

    /**
     * @param VersionInterface $draft
     * @param list<int> $held The store views whose header shows the menu
     * @return PublishingOutlook
     */
    private function outlook(VersionInterface $draft, array $held): PublishingOutlook
    {
        $drafts = $this->createStub(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn($draft);
        $headers = $this->createStub(HeaderPlacementInterface::class);
        $headers->method('storeIdsOf')->willReturn($held);

        return new PublishingOutlook($drafts, new HeaderHandover(), $headers);
    }

    /**
     * @param string $place
     * @param list<int> $served
     * @return VersionInterface
     */
    private function version(string $place, array $served): VersionInterface
    {
        $draft = $this->createStub(VersionInterface::class);
        $draft->method('getPlacement')->willReturn((new PlacementFactoryFake())->create($place, $served));

        return $draft;
    }
}
