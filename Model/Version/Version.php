<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenuApi\Api\Data\Menu\MenuPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * A version of a menu as it is stored
 *
 * Its tree, its changes, its Design and its placement stay in their stored form until first asked for, so a
 * list of versions reads none of them. A new instance holds nothing. The withData() method returns a populated copy.
 */
class Version implements VersionInterface
{
    /**
     * @var int
     */
    private int $id = 0;

    /**
     * @var int
     */
    private int $menuId = 0;

    /**
     * @var string
     */
    private string $kind = self::KIND_DRAFT;

    /**
     * @var int|null
     */
    private ?int $number = null;

    /**
     * @var string
     */
    private string $name = '';

    /**
     * @var string|null
     */
    private ?string $storedTree = null;

    /**
     * @var string|null
     */
    private ?string $storedChanges = null;

    /**
     * @var string|null
     */
    private ?string $liveFrom = null;

    /**
     * @var string|null
     */
    private ?string $startsAt = null;

    /**
     * @var string|null
     */
    private ?string $endsAt = null;

    /**
     * @var string
     */
    private string $savedAt = '';

    /**
     * @var string
     */
    private string $savedBy = '';

    /**
     * @var string
     */
    private string $note = '';

    /**
     * @var int
     */
    private int $revision = 1;

    /**
     * @var string|null
     */
    private ?string $storedDesign = null;

    /**
     * @var string|null
     */
    private ?string $storedPlacement = null;

    /**
     * @var bool
     */
    private bool $applied = false;

    /**
     * @var int|null
     */
    private ?int $restoredFrom = null;

    /**
     * @var TreeInterface|null
     */
    private ?TreeInterface $tree = null;

    /**
     * @var list<ChangeInterface>|null
     */
    private ?array $changes = null;

    /**
     * @var MenuDesignInterface|null
     */
    private ?MenuDesignInterface $design = null;

    /**
     * @var MenuPlacementInterface|null
     */
    private ?MenuPlacementInterface $placement = null;

    /**
     * @param TreeParserInterface $parser Reads the stored tree and changes when they are first asked for
     * @param MenuDesignReader $designs Reads the stored Design when it is first asked for
     * @param StoredPlacement $placements Reads a placement when it is first asked for
     */
    public function __construct(
        private readonly TreeParserInterface $parser,
        private readonly MenuDesignReader $designs,
        private readonly StoredPlacement $placements
    ) {
    }

    /**
     * A copy holding what was read
     *
     * @param int $id
     * @param int $menuId
     * @param string $kind
     * @param int|null $number
     * @param string $name
     * @param string|null $tree the stored tree
     * @param string|null $changes the stored changes
     * @param string|null $liveFrom
     * @param string|null $startsAt
     * @param string|null $endsAt
     * @param string $savedAt
     * @param string $savedBy
     * @param string $note
     * @param int $revision how many times its tree has been stored
     * @param string|null $design the stored Design; null for a campaign, or for a version stored with the defaults
     * @param string|null $placement the placement a draft stores, or a regular version published at a set time
     *     applies; null when it stores none
     * @param bool $applied Whether the publication's placement has been applied or superseded
     * @param int|null $restoredFrom The number of the published version the draft was put back from
     * @return self
     */
    public function withData(
        int $id,
        int $menuId,
        string $kind,
        ?int $number,
        string $name,
        ?string $tree,
        ?string $changes,
        ?string $liveFrom,
        ?string $startsAt,
        ?string $endsAt,
        string $savedAt,
        string $savedBy,
        string $note,
        int $revision,
        ?string $design,
        ?string $placement = null,
        bool $applied = false,
        ?int $restoredFrom = null
    ): self {
        $copy = clone $this;
        $copy->id = $id;
        $copy->menuId = $menuId;
        $copy->kind = $kind;
        $copy->number = $number;
        $copy->name = $name;
        $copy->storedTree = $tree;
        $copy->storedChanges = $changes;
        $copy->liveFrom = $liveFrom;
        $copy->startsAt = $startsAt;
        $copy->endsAt = $endsAt;
        $copy->savedAt = $savedAt;
        $copy->savedBy = $savedBy;
        $copy->note = $note;
        $copy->revision = $revision;
        $copy->storedDesign = $design;
        $copy->storedPlacement = $placement;
        $copy->applied = $applied;
        $copy->restoredFrom = $restoredFrom;
        $copy->tree = null;
        $copy->changes = null;
        $copy->design = null;
        $copy->placement = null;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function getMenuId(): int
    {
        return $this->menuId;
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getNumber(): ?int
    {
        return $this->number;
    }

    /**
     * @inheritDoc
     */
    public function getRevision(): int
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidTreeException When the stored tree no longer reads
     */
    public function getTree(): ?TreeInterface
    {
        if ($this->storedTree === null) {
            return null;
        }

        return $this->tree ??= $this->parser->parse($this->storedTree);
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidDesignException When the stored Design no longer reads
     */
    public function getDesign(): ?MenuDesignInterface
    {
        if ($this->kind === self::KIND_CAMPAIGN) {
            return null;
        }

        return $this->design ??= $this->designs->readJson($this->storedDesign);
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException When the draft stores no placement and its menu is gone
     * @throws \UnexpectedValueException When the stored placement no longer reads
     */
    public function getPlacement(): ?MenuPlacementInterface
    {
        if ($this->kind === self::KIND_CAMPAIGN
            || ($this->kind === self::KIND_REGULAR && $this->storedPlacement === null)
        ) {
            return null;
        }

        return $this->placement ??= $this->placements->of($this->menuId, $this->storedPlacement);
    }

    /**
     * @inheritDoc
     */
    public function getUnappliedPlacement(): ?MenuPlacementInterface
    {
        return $this->kind === self::KIND_REGULAR && !$this->applied ? $this->getPlacement() : null;
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidTreeException When the stored changes no longer read
     */
    public function getChanges(): array
    {
        if ($this->storedChanges === null) {
            return [];
        }

        return $this->changes ??= $this->parser->parseChanges($this->storedChanges);
    }

    /**
     * @inheritDoc
     */
    public function getLiveFrom(): ?string
    {
        return $this->liveFrom;
    }

    /**
     * @inheritDoc
     */
    public function getStartsAt(): ?string
    {
        return $this->startsAt;
    }

    /**
     * @inheritDoc
     */
    public function getEndsAt(): ?string
    {
        return $this->endsAt;
    }

    /**
     * @inheritDoc
     */
    public function getSavedAt(): string
    {
        return $this->savedAt;
    }

    /**
     * @inheritDoc
     */
    public function getSavedBy(): string
    {
        return $this->savedBy;
    }

    /**
     * @inheritDoc
     */
    public function getNote(): string
    {
        return $this->note;
    }

    /**
     * @inheritDoc
     */
    public function getRestoredFrom(): ?int
    {
        return $this->restoredFrom;
    }
}
