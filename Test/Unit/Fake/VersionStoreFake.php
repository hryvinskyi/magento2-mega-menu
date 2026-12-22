<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Version\CampaignStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * The version table held in memory: the versions a test puts in, and every campaign inserted
 */
class VersionStoreFake implements
    DraftStoreInterface,
    RegularStoreInterface,
    CampaignStoreInterface,
    VersionLookupInterface
{
    /**
     * The campaigns inserted, in the order they were inserted
     *
     * @var list<array{menuId: int, name: string, changes: string, startsAt: string|null, endsAt: string|null,
     *     savedAt: string, actor: string}>
     */
    public array $campaigns = [];

    /**
     * The drafts replaced, in the order they were replaced
     *
     * @var list<array{menuId: int, tree: string, design: MenuDesignInterface, savedAt: string, actor: string,
     *     revision: int}>
     */
    public array $replacedDrafts = [];

    /**
     * The ids of the versions deleted, in the order they were deleted
     *
     * @var list<int>
     */
    public array $deleted = [];

    /**
     * @param list<VersionInterface> $versions versions the table holds before the test
     */
    public function __construct(private readonly array $versions = [])
    {
    }

    public function find(int $versionId): ?VersionInterface
    {
        foreach ($this->versions as $version) {
            if ($version->getId() === $versionId) {
                return $version;
            }
        }

        return null;
    }

    public function draftOf(int $menuId): ?VersionInterface
    {
        foreach ($this->of($menuId, VersionInterface::KIND_DRAFT) as $version) {
            return $version;
        }

        return null;
    }

    public function insertDraft(
        int $menuId,
        string $tree,
        MenuDesignInterface $design,
        string $savedAt,
        string $actor
    ): int {
        throw new \LogicException('Not used by these tests.');
    }

    public function replaceDraft(
        int $menuId,
        string $tree,
        MenuDesignInterface $design,
        string $savedAt,
        string $actor,
        int $revision,
        ?MenuPlacementInterface $placement = null,
        ?int $restoredFrom = null
    ): void {
        $this->replacedDrafts[] = [
            'menuId' => $menuId,
            'tree' => $tree,
            'design' => $design,
            'savedAt' => $savedAt,
            'actor' => $actor,
            'revision' => $revision,
        ];
    }

    public function replacePlacement(
        int $menuId,
        MenuPlacementInterface $placement,
        string $savedAt,
        string $actor,
        int $revision
    ): void {
        throw new \LogicException('Not used by these tests.');
    }

    public function insertRegular(
        int $menuId,
        int $number,
        string $tree,
        MenuDesignInterface $design,
        string $liveFrom,
        string $savedAt,
        string $actor,
        string $note
    ): int {
        throw new \LogicException('Not used by these tests.');
    }

    public function regularsOf(int $menuId): array
    {
        return $this->of($menuId, VersionInterface::KIND_REGULAR);
    }

    public function insertCampaign(
        int $menuId,
        string $name,
        string $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $savedAt,
        string $actor,
        string $note = ''
    ): int {
        $this->campaigns[] = [
            'menuId' => $menuId,
            'name' => $name,
            'changes' => $changes,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'savedAt' => $savedAt,
            'actor' => $actor,
        ];

        return 1000 + count($this->campaigns);
    }

    public function updateCampaign(
        int $versionId,
        string $name,
        string $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $savedAt,
        string $actor,
        int $revision,
        string $note = ''
    ): void {
        throw new \LogicException('Not used by these tests.');
    }

    public function deleteCampaign(int $versionId): void
    {
        throw new \LogicException('Not used by these tests.');
    }

    public function deleteByIds(array $versionIds): void
    {
        $this->deleted = [...$this->deleted, ...$versionIds];
    }

    public function listOf(int $menuId): array
    {
        return array_values(array_filter(
            $this->versions,
            static fn (VersionInterface $version): bool => $version->getMenuId() === $menuId
        ));
    }

    /**
     * @return list<VersionInterface>
     */
    private function of(int $menuId, string $kind): array
    {
        return array_values(array_filter(
            $this->listOf($menuId),
            static fn (VersionInterface $version): bool => $version->getKind() === $kind
        ));
    }
}
