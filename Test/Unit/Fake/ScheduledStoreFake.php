<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Version\ScheduledStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * Scheduled publishes held in memory: the ones due are given; every read is recorded
 */
class ScheduledStoreFake implements ScheduledStoreInterface
{
    /**
     * @var list<string> what was asked, in order
     */
    public array $calls = [];

    /**
     * @param list<VersionInterface> $due the scheduled publishes whose time has come
     */
    public function __construct(private readonly array $due = [])
    {
    }

    public function insertScheduled(
        int $menuId,
        int $number,
        string $tree,
        MenuDesignInterface $design,
        MenuPlacementInterface $placement,
        string $liveFrom,
        string $savedAt,
        string $actor,
        string $note
    ): int {
        throw new \LogicException('Not used by these tests.');
    }

    public function pendingOf(int $menuId, string $instant): ?VersionInterface
    {
        throw new \LogicException('Not used by these tests.');
    }

    public function replaceWaitingPlacement(int $menuId, MenuPlacementInterface $placement): void
    {
        throw new \LogicException('Not used by these tests.');
    }

    public function deletePending(int $menuId, string $instant): int
    {
        throw new \LogicException('Not used by these tests.');
    }

    public function dueBy(string $instant, ?int $menuId = null): array
    {
        $this->calls[] = 'due';

        return array_values(array_filter(
            $this->due,
            static fn (VersionInterface $version): bool => $menuId === null || $version->getMenuId() === $menuId
        ));
    }

    public function markApplied(int $versionId, string $appliedAt): bool
    {
        throw new \LogicException('Not used by these tests.');
    }
}
