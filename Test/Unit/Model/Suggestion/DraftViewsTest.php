<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewNameInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Answers;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewStore;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewText;
use Hryvinskyi\MegaMenu\Model\Suggestion\Settings;
use Hryvinskyi\MegaMenu\Model\Suggestion\Snapshot;
use Hryvinskyi\MegaMenu\Model\Suggestion\Suggestions;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use PHPUnit\Framework\TestCase;

class DraftViewsTest extends TestCase
{
    public function testChoicesKeepOnlyActiveDraftViewsAndUseTheDefaultOnlyWithoutAssignments(): void
    {
        $service = new Suggestions(
            $this->createStub(Settings::class),
            $this->createStub(ProviderPoolInterface::class),
            $this->createStub(Queue::class),
            $this->createStub(ReviewStore::class),
            new ReviewText(),
            $this->snapshots(),
            $this->createStub(Answers::class),
            $this->createStub(StoreViewNameInterface::class)
        );
        self::assertSame([3, 5], $service->storeIdsOf(10));
        self::assertSame([], $service->storeIdsOf(11));
        self::assertSame([1], $service->storeIdsOf(12));
    }

    public function testAnActiveDefaultOutsideTheAssignedViewsCannotSupplyReviewData(): void
    {
        $snapshots = $this->snapshots();
        self::assertNotNull($snapshots->available(10, 5));
        self::assertNull($snapshots->available(10, 1));
    }

    private function snapshots(): Snapshot
    {
        $reviews = $this->createStub(ReviewStore::class);
        $reviews->method('active')->willReturnCallback(
            static fn (array $ids): array => array_values(array_filter(
                $ids,
                static fn (mixed $id): bool => in_array($id, [1, 3, 5], true)
            ))
        );
        $defaults = $this->createStub(DefaultStoreViewInterface::class);
        $defaults->method('defaultStoreId')->willReturn(1);
        $versions = $this->createStub(MenuVersionsInterface::class);
        $drafts = [];
        $parser = TreeFixture::parser();
        $tree = $parser->parse(TreeFixture::menu([]));
        foreach ([10 => [3, 4, 5], 11 => [4], 12 => []] as $menu => $ids) {
            $placement = $this->createStub(MenuPlacementInterface::class);
            $placement->method('getStoreIds')->willReturn($ids);
            $draft = $this->createStub(VersionInterface::class);
            $draft->method('getPlacement')->willReturn($placement);
            $draft->method('getTree')->willReturn($tree);
            $drafts[] = [$menu, $draft];
        }
        $versions->method('draftOf')->willReturnMap($drafts);
        return new Snapshot($versions, $reviews, $defaults, $parser);
    }
}
