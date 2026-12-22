<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Storage\Instant;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Exception\VersionRefusedException;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionLifecycleInterface;
use Hryvinskyi\MegaMenuApi\Api\VersionRefusal;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Ends, unschedules and copies campaigns, and makes a regular version the draft again
 *
 * Each is a save the way an edit is one: a campaign is replaced against the revision it was read at, so a campaign
 * saved by someone else between the read and the write is refused; a regular version becomes the draft against the
 * revision the caller read the draft at.
 */
class VersionLifecycle implements VersionLifecycleInterface
{
    /**
     * @param VersionLookupInterface $lookup
     * @param CampaignWrites $campaigns
     * @param DraftSaving $drafts
     * @param DraftContentFactoryInterface $contents
     * @param UtcClockInterface $clock
     * @param LiveVersionRule $rule Whether a campaign runs at an instant
     */
    public function __construct(
        private readonly VersionLookupInterface $lookup,
        private readonly CampaignWrites $campaigns,
        private readonly DraftSaving $drafts,
        private readonly DraftContentFactoryInterface $contents,
        private readonly UtcClockInterface $clock,
        private readonly LiveVersionRule $rule
    ) {
    }

    /**
     * @inheritDoc
     */
    public function endNow(int $campaignId, string $actor): VersionInterface
    {
        $campaign = $this->campaign($campaignId);
        $now = $this->clock->now()->format(Instant::FORMAT);
        if (!$this->rule->runs($campaign, $now) || $campaign->getStartsAt() === $now) {
            throw new VersionRefusedException(
                __('The campaign %1 does not run now, so it cannot end now.', $campaignId),
                VersionRefusal::CampaignNotLive
            );
        }

        return $this->replaced($campaign, $campaign->getStartsAt(), $now, $actor);
    }

    /**
     * @inheritDoc
     */
    public function unschedule(int $campaignId, string $actor): VersionInterface
    {
        return $this->replaced($this->campaign($campaignId), null, null, $actor);
    }

    /**
     * @inheritDoc
     */
    public function copyUndated(int $campaignId, string $actor): VersionInterface
    {
        $campaign = $this->campaign($campaignId);

        return $this->version($this->campaigns->save(
            $campaign->getMenuId(),
            null,
            $campaign->getName(),
            $campaign->getChanges(),
            null,
            null,
            $actor,
            null,
            $campaign->getNote()
        ));
    }

    /**
     * @inheritDoc
     */
    public function restoreAsDraft(int $regularVersionId, int $revision, string $actor): VersionInterface
    {
        $version = $this->version($regularVersionId);
        $tree = $version->getTree();
        $design = $version->getDesign();
        if ($version->getKind() !== VersionInterface::KIND_REGULAR || $tree === null || $design === null) {
            throw new VersionRefusedException(
                __('The version %1 is not a published version, so it cannot become the draft.', $regularVersionId),
                VersionRefusal::NotRegular
            );
        }

        return $this->drafts->save(
            $version->getMenuId(),
            $this->contents->create($tree, $design),
            $actor,
            $revision,
            $version->getNumber()
        );
    }

    /**
     * A campaign stored again with new dates, against the revision it was read at
     *
     * @param VersionInterface $campaign
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $actor
     * @return VersionInterface
     * @throws NoSuchEntityException
     * @throws StaleDraftException
     */
    private function replaced(
        VersionInterface $campaign,
        ?string $startsAt,
        ?string $endsAt,
        string $actor
    ): VersionInterface {
        return $this->version($this->campaigns->save(
            $campaign->getMenuId(),
            $campaign->getId(),
            $campaign->getName(),
            $campaign->getChanges(),
            $startsAt,
            $endsAt,
            $actor,
            $campaign->getRevision()
        ));
    }

    /**
     * A campaign, refused when the version is not one
     *
     * @param int $campaignId
     * @return VersionInterface
     * @throws NoSuchEntityException
     */
    private function campaign(int $campaignId): VersionInterface
    {
        $version = $this->lookup->find($campaignId);
        if ($version === null || $version->getKind() !== VersionInterface::KIND_CAMPAIGN) {
            throw new NoSuchEntityException(__('No campaign has the id %1.', $campaignId));
        }

        return $version;
    }

    /**
     * A version by its id
     *
     * @param int $versionId
     * @return VersionInterface
     * @throws NoSuchEntityException
     */
    private function version(int $versionId): VersionInterface
    {
        return $this->lookup->find($versionId)
            ?? throw new NoSuchEntityException(__('No version of a menu has the id %1.', $versionId));
    }
}
