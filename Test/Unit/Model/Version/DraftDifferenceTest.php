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
use Hryvinskyi\MegaMenuApi\Api\PublishingOutlookInterface;
use Hryvinskyi\MegaMenu\Model\Version\DraftDifference;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a draft would change once published is the tree's changes, and one change more for a Design that differs
 * from the live version's, and one more when the publish moves the menu
 *
 * A Design with its choices named in another order is the same Design.
 */
class DraftDifferenceTest extends TestCase
{
    private const LIVE_ITEMS = ['i_a', 'i_b'];

    /**
     * @return array<string, array{list<string>, array<string, mixed>, bool, int}>
     */
    public static function drafts(): array
    {
        $same = ['from' => ['hyva' => 'lg', 'luma' => 'md']];

        return [
            'a draft equal to what is live' => [self::LIVE_ITEMS, $same, false, 0],
            'a tree with two changes counts each of them' => [
                ['i_b', 'i_a', 'i_c'], $same, false, 2
            ],
            'a Design that differs counts as one change' => [
                self::LIVE_ITEMS,
                ['from' => ['hyva' => 'lg', 'luma' => 'md'], 'hl' => '#7a4b1f'],
                false,
                1,
            ],
            'the same Design with its breakpoint sets named in another order' => [
                self::LIVE_ITEMS,
                ['from' => ['luma' => 'md', 'hyva' => 'lg']],
                false,
                0,
            ],
            'a publish that moves the menu counts as one change' => [self::LIVE_ITEMS, $same, true, 1],
            'a tree, a Design and a placement that all differ add up' => [
                ['i_a'],
                ['hl' => '#7a4b1f'],
                true,
                3,
            ],
        ];
    }

    /**
     * @param list<string> $draftItems
     * @param array<string, mixed> $draftDesign
     */
    #[DataProvider('drafts')]
    public function testADraftCountsTheTreesChangesAndOneForEachOfItsDesignAndPlacementThatDiffer(
        array $draftItems,
        array $draftDesign,
        bool $moves,
        int $changes
    ): void {
        $outlook = $this->createConfiguredStub(PublishingOutlookInterface::class, ['movesMenu' => $moves]);

        self::assertSame($changes, (new DraftDifference(F::diff(), $outlook))->count(
            $this->version(self::LIVE_ITEMS, ['from' => ['hyva' => 'lg', 'luma' => 'md']]),
            $this->version($draftItems, $draftDesign),
            $this->createStub(MenuInterface::class)
        ));
    }

    /**
     * A version holding a tree of items that link nowhere and a Design
     *
     * @param list<string> $items
     * @param array<string, mixed> $design
     * @return VersionInterface
     */
    private function version(array $items, array $design): VersionInterface
    {
        $version = $this->createStub(VersionInterface::class);
        $version->method('getTree')->willReturn(F::parser()->parse(F::menu(array_map(
            static fn (string $id): array => F::item($id),
            $items
        ))));
        $version->method('getDesign')->willReturn(WriteFixture::design($design));

        return $version;
    }
}
