<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\CampaignChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Keeps a menu's draft and its campaigns
 *
 * A menu has exactly one draft, written with the menu: saving replaces its tree and never adds a second, and the
 * save itself — the menu's turn, the revision the caller read and the write — is DraftSaving's. A campaign
 * runs from its start up to, not including, its end, so its end comes after its start, and both are instants the
 * calendar and the clock have; a campaign without dates has neither, and never runs until it is given them. It is
 * named the way a menu is named; storing it, against the revision the caller read, is CampaignWrites'.
 */
class Versions implements MenuVersionsInterface, VersionEditingInterface
{
    /**
     * @param VersionLookupInterface $lookup
     * @param DraftStoreInterface $drafts
     * @param CampaignWrites $campaigns
     * @param DraftSaving $draftSaving
     * @param UnpublishedChanges $unpublished
     * @param CurrentRegular $current
     * @param MenuName $names What a name must be
     * @param Instant $instants What an instant must be
     * @param TreeParserInterface $parser
     * @param CampaignChangesInterface $campaignChanges
     */
    public function __construct(
        private readonly VersionLookupInterface $lookup,
        private readonly DraftStoreInterface $drafts,
        private readonly CampaignWrites $campaigns,
        private readonly DraftSaving $draftSaving,
        private readonly UnpublishedChanges $unpublished,
        private readonly CurrentRegular $current,
        private readonly MenuName $names,
        private readonly Instant $instants,
        private readonly TreeParserInterface $parser,
        private readonly CampaignChangesInterface $campaignChanges
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $versionId): VersionInterface
    {
        return $this->lookup->find($versionId)
            ?? throw new NoSuchEntityException(__('No version of a menu has the id %1.', $versionId));
    }

    /**
     * @inheritDoc
     */
    public function draftOf(int $menuId): VersionInterface
    {
        return $this->drafts->draftOf($menuId)
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
    }

    /**
     * @inheritDoc
     */
    public function saveDraft(
        int $menuId,
        DraftContentInterface $draft,
        string $actor,
        ?int $revision = null
    ): VersionInterface {
        return $this->draftSaving->save($menuId, $draft, $actor, $revision);
    }

    /**
     * @inheritDoc
     */
    public function unpublishedChanges(int $menuId): int
    {
        return $this->unpublished->of($menuId) ?? 0;
    }

    /**
     * @inheritDoc
     */
    public function regularInEffect(int $menuId): ?VersionInterface
    {
        return $this->current->of($menuId);
    }

    /**
     * @inheritDoc
     */
    public function campaignBaseKey(VersionInterface $base): string
    {
        return hash('sha256', implode(':', [
            $base->getMenuId(),
            $base->getId(),
            $base->getRevision(),
            $this->parser->print($this->baseTree($base)),
        ]));
    }

    /**
     * @inheritDoc
     */
    public function saveCampaignTree(
        int $menuId,
        string $name,
        TreeInterface $tree,
        string $baseKey,
        ?string $startsAt,
        ?string $endsAt,
        string $actor,
        ?int $versionId,
        ?int $revision,
        ?string $note = null
    ): VersionInterface {
        $this->checkPeriod($startsAt, $endsAt);

        return $this->campaigns->saveFromTree(
            $menuId,
            $versionId,
            $this->checkedName($name),
            fn (): array => $this->changesFromBase($menuId, $baseKey, $tree),
            $startsAt,
            $endsAt,
            $actor,
            $revision,
            $note
        );
    }

    /**
     * Measure the edited tree against the version in effect after the menu was locked.
     *
     * @param int $menuId
     * @param string $baseKey
     * @param TreeInterface $edited
     * @return list<ChangeInterface>
     * @throws StaleDraftException
     * @throws NoSuchEntityException
     */
    private function changesFromBase(int $menuId, string $baseKey, TreeInterface $edited): array
    {
        $base = $this->regularInEffect($menuId) ?? $this->draftOf($menuId);
        if ($this->campaignBaseKey($base) !== $baseKey) {
            throw new StaleDraftException(__('The campaign base of menu %1 has changed since it was read.', $menuId));
        }

        return $this->campaignChanges->between($this->baseTree($base), $edited);
    }

    /**
     * The tree shared by the fingerprint and the comparison.
     *
     * @param VersionInterface $base
     * @return TreeInterface
     * @throws NoSuchEntityException
     */
    private function baseTree(VersionInterface $base): TreeInterface
    {
        return $base->getTree()
            ?? throw new NoSuchEntityException(__('No version of a menu has the id %1.', $base->getId()));
    }

    /**
     * @inheritDoc
     */
    public function saveCampaign(
        int $menuId,
        string $name,
        array $changes,
        ?string $startsAt,
        ?string $endsAt,
        string $actor,
        ?int $versionId = null,
        ?int $revision = null,
        ?string $note = null
    ): VersionInterface {
        $this->checkPeriod($startsAt, $endsAt);
        $name = $this->checkedName($name);

        return $this->get(
            $this->campaigns->save($menuId, $versionId, $name, $changes, $startsAt, $endsAt, $actor, $revision, $note)
        );
    }

    /**
     * @inheritDoc
     */
    public function deleteCampaign(int $versionId): void
    {
        $this->campaigns->delete($versionId);
    }

    /**
     * @inheritDoc
     */
    public function listOf(int $menuId): array
    {
        return $this->lookup->listOf($menuId);
    }

    /**
     * Refuse a period that is not two instants the calendar and the clock have, the end after the start, or none
     *
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @return void
     * @throws InputException
     */
    private function checkPeriod(?string $startsAt, ?string $endsAt): void
    {
        if ($startsAt === null && $endsAt === null) {
            return;
        }
        if ($startsAt === null || $endsAt === null) {
            throw new InputException(__('A campaign has a start and an end, or neither.'));
        }
        if (!$this->instants->isInstant($startsAt) || !$this->instants->isInstant($endsAt)) {
            throw new InputException(__(
                'A campaign starts and ends at an instant of the calendar written as "%1".',
                Instant::FORMAT
            ));
        }
        if ($endsAt <= $startsAt) {
            throw new InputException(__('A campaign ends after it starts.'));
        }
    }

    /**
     * Get a campaign's name as it is kept, the name rule of a menu being the name rule of a campaign
     *
     * @param string $typed
     * @return string
     * @throws InputException When the name is nothing but spaces, or longer than a name may be
     */
    private function checkedName(string $typed): string
    {
        try {
            return $this->names->checked($typed);
        } catch (MenuRefusedException $refusal) {
            throw new InputException(
                __(
                    'A campaign is named with 1 to %1 characters once the spaces around it are taken off.',
                    MenuName::MAX_LENGTH
                ),
                $refusal
            );
        }
    }
}
