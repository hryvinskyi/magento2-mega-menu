<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * A version of a menu as it is stored
 *
 * Its tree and its changes stay in their stored form until first asked for, so a list of versions reads none of
 * them. A new instance holds nothing; what was read arrives through withData(), which answers a copy.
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
     * @var TreeInterface|null
     */
    private ?TreeInterface $tree = null;

    /**
     * @var list<ChangeInterface>|null
     */
    private ?array $changes = null;

    /**
     * @param TreeParserInterface $parser Reads the stored tree and changes when they are first asked for
     */
    public function __construct(private readonly TreeParserInterface $parser)
    {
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
        int $revision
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
        $copy->tree = null;
        $copy->changes = null;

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
}
